<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Ticket;
use App\Models\Category;
use App\Models\TicketLog;
use App\Models\User;

class TicketController extends Controller
{
    /**
     * List tickets (admin/helpdesk) + filter & search.
     */
    public function index(Request $request)
    {
        $query = Ticket::with([
            'user:id,name',
            'category:id,name,parent_id',
            'assignee:id,name',
        ]);

        // Normalisasi status dari UI (on-going -> on_going)
        $status = $request->filled('status')
            ? str_replace('-', '_', strtolower($request->status))
            : null;

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        // Priority (normalisasi ke lower)
        if ($request->filled('priority')) {
            $query->where('priority', strtolower($request->priority));
        }

        // Category
        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->category_id);
        }

        // Assignee (teknisi)
        if ($request->filled('assignee_id')) {
            $query->where('assignee_id', (int) $request->assignee_id);
        }

        // Search: pakai ILIKE khusus pgsql, fallback LIKE lainnya
        if ($request->filled('search')) {
            $term = $request->search;
            $likeOp = DB::getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->where(function ($q) use ($term, $likeOp) {
                $q->where('title', $likeOp, "%{$term}%")
                  ->orWhere('ticket_number', $likeOp, "%{$term}%")
                  ->orWhere('description', $likeOp, "%{$term}%");
            });
        }

        // Time filter
        if ($request->time === 'this_week') {
            $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($request->time === 'today') {
            $query->whereDate('created_at', now()->toDateString());
        }

        $tickets = $query->latest()->paginate(10)->withQueryString();

        // Data untuk filter bar
        $technicians = User::technicians()->orderBy('name')->get(['id','name']);
        $categories  = Category::orderBy('name')->get(['id','name','parent_id']);

        return view('admin.tickets.index', compact('tickets', 'technicians', 'categories'));
    }

    /**
     * Form user membuat tiket.
     */
    public function create()
    {
        // Tampilkan kategori beserta anaknya jika perlu.
        $categories = Category::with('children')->orderBy('name')->get();
        return view('user.tickets.create', compact('categories'));
    }

    /**
     * Simpan tiket baru dari user + auto-assign teknisi kategori.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'priority'    => ['required', Rule::in(['high','medium','low','High','Medium','Low'])],
            'description' => 'required|string',
            'location'    => 'required|string|max:255',
            'attachment.*'=> 'nullable|file|max:10240',
        ]);

        $ticket = Ticket::create([
            'ticket_number' => 'TCK-' . now()->format('YmdHis'),
            'user_id'       => auth()->id(),
            'category_id'   => (int) $data['category_id'],
            'title'         => $data['title'],
            'description'   => $data['description'],
            'location'      => $data['location'],
            'priority'      => strtolower($data['priority']),
            'status'        => 'new',
        ]);

        // === Auto-assign teknisi sesuai kategori ===
        $category = Category::with('parent')->find($ticket->category_id);

        // Kandidat teknisi: terpasang di kategori ini
        $candidateIds = $category?->users()->technicians()->pluck('users.id')->all() ?? [];

        // Fallback: coba parent category
        if (empty($candidateIds) && $category?->parent) {
            $candidateIds = $category->parent->users()->technicians()->pluck('users.id')->all();
        }

        if (!empty($candidateIds)) {
            // Pilih teknisi dengan tiket open (!= resolved) paling sedikit
            $loadMap = [];
            foreach ($candidateIds as $uid) {
                $loadMap[$uid] = Ticket::where('assignee_id', $uid)
                    ->where('status', '!=', 'resolved')
                    ->count();
            }
            asort($loadMap); // ascending
            $chosenId = array_key_first($loadMap);

            $ticket->update(['assignee_id' => $chosenId]);

            TicketLog::create([
                'ticket_id' => $ticket->id,
                'user_id'   => auth()->id(), // atau null jika System
                'status'    => 'assigned',
                'note'      => 'Auto-assigned to technician ID: '.$chosenId,
            ]);
        }

        // Simpan lampiran ke disk public
        if ($request->hasFile('attachment')) {
            foreach ($request->file('attachment') as $file) {
                $path = $file->store('attachments', 'public');
                $ticket->attachments()->create(['file_path' => $path]);
            }
        }

        return redirect()->route('user.tickets.index')->with('success', 'Ticket berhasil dibuat.');
    }

    /**
     * Detail tiket untuk admin + data teknisi untuk manual assign.
     */
    public function show(Ticket $ticket)
    {
        $ticket->load([
            'user:id,name',
            // penting: bawa priority_id + relasi priority agar accessor bekerja
            'category:id,name,parent_id,priority_id',
            'category.priority:id,name,response_time_minutes',
            'category.parent:id,name',
            'department.directorate',
            'assignee:id,name',
            'logs.user:id,name',
            'attachments',
        ]);

        // teknisi relevan: yang menangani kategori ticket (fallback: semua teknisi)
        $technicians = User::technicians()
            ->with('categories:id,name') // tampilkan kategori di modal/dropdown
            ->whereHas('categories', fn($q) => $q->where('categories.id', $ticket->category_id))
            ->orderBy('name')
            ->get(['id','name']);

        if ($technicians->isEmpty()) {
            $technicians = User::technicians()
                ->with('categories:id,name')
                ->orderBy('name')
                ->get(['id','name']);
        }

        return view('admin.tickets.show', compact('ticket', 'technicians'));
    }


    /**
     * Admin update: status, priority, assignee, note (buat log).
     * Semua field opsional; hanya yang dikirim akan diubah.
     */
    public function update(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'status'      => ['nullable', Rule::in(['new','on_going','resolved'])],
            'priority'    => ['nullable', Rule::in(['low','medium','high'])],
            'assignee_id' => ['nullable', 'exists:users,id'], // boleh kosong untuk unassign
            'note'        => ['nullable', 'string', 'max:2000'],
        ]);

        // Build payload hanya dari field yang ada
        $payload = [];
        foreach (['status','priority','assignee_id'] as $f) {
            if ($request->filled($f) || $request->has($f)) {
                // has() true walau null → bisa unassign
                $payload[$f] = $request->input($f);
            }
        }

        $before = $ticket->only(['status','priority','assignee_id']);
        if (!empty($payload)) {
            $ticket->update($payload);
        }

        // Log ringkas
        $note = $data['note'] ?? null;
        if (!$note) {
            $note = sprintf(
                "Admin updated: status %s→%s; priority %s→%s; assignee %s→%s",
                $before['status'] ?? '-',
                $payload['status'] ?? $before['status'] ?? '-',
                $before['priority'] ?? '-',
                $payload['priority'] ?? $before['priority'] ?? '-',
                $before['assignee_id'] ?: '-',
                array_key_exists('assignee_id', $payload) ? ($payload['assignee_id'] ?: '-') : ($before['assignee_id'] ?: '-')
            );
        }

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'user_id'   => auth()->id(),
            'status'    => 'admin_update',
            'note'      => $note,
        ]);

        return back()->with('success', 'Ticket updated.');
    }

    /**
     * Quick reply/comment.
     */
    public function reply(Request $request, Ticket $ticket)
    {
        $request->validate([
            'status' => ['required', Rule::in(['new','on_going','resolved'])],
            'note'   => 'required|string|max:2000',
        ]);

        $ticket->update(['status' => $request->status]);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'user_id'   => auth()->id(),
            'status'    => $request->status,
            'note'      => $request->note,
        ]);

        return redirect()->route('admin.tickets.show', $ticket->id)
                         ->with('success', 'Reply submitted!');
    }
}
