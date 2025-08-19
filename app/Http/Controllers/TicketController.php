<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Ticket;
use App\Models\Category;
use App\Models\TicketLog;
use Illuminate\Support\Facades\Schema;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $query = Ticket::with(['user', 'technician']);

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'ILIKE', '%' . $request->search . '%')
                  ->orWhere('ticket_number', 'ILIKE', '%' . $request->search . '%');
            });
        }

        if ($request->time === 'this_week') {
            $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        }

        $tickets = $query->latest()->paginate(10);
        return view('user.tickets.index', compact('tickets'));
    }

    public function create()
    {
        $categories = Category::all();
        return view('user.tickets.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'         => 'required|string',
            'category_id'   => 'required|exists:categories,id',
            'priority'      => 'required|in:high,medium,low',
            'description'   => 'required|string',
            'location'      => 'nullable|string',
            'attachment'    => 'nullable',
            'attachment.*'  => 'nullable|file|max:10240|mimes:jpg,jpeg,png,pdf',
        ]);

        $priority = strtolower($request->priority);

        // Ambil kategori
        $category = Category::findOrFail($request->category_id);

        if ($category->parent_id) {
            $category = $category->parent;
        }

        // Ambil semua teknisi yang bisa menangani kategori ini
        $candidateIds = $category->users()
            ->when(\Schema::hasColumn('users', 'role'), function ($q) {
                $q->where('role', 'it_support');
            })
            ->pluck('id');

        \Log::info('Candidate teknisi: ', $candidateIds->toArray());

        $assignedTechnician = null;

        if ($candidateIds->isNotEmpty()) {
            $activeStatuses = ['new', 'on_going'];
            $load = Ticket::select('assigned_to', DB::raw('COUNT(*) as cnt'))
                ->whereIn('status', $activeStatuses)
                ->whereIn('assigned_to', $candidateIds)
                ->groupBy('assigned_to')
                ->pluck('cnt', 'assigned_to');

            $minLoad = $load->isNotEmpty() ? min($load->values()->all()) : 0;

            $lightest = $candidateIds->filter(function ($uid) use ($load, $minLoad) {
                return ($load[$uid] ?? 0) === $minLoad;
            });

            $assignedTechnician = $lightest->isNotEmpty()
                ? $lightest->values()->random()
                : $candidateIds->values()->random();
        }

        \Log::info('Assigned technician terpilih: ' . $assignedTechnician);

        // Buat tiket
        $ticket = Ticket::create([
            'ticket_number' => 'TCK-' . now()->format('YmdHis'),
            'user_id'       => auth()->id(),
            'assigned_to'   => $assignedTechnician,
            'category_id'   => $request->category_id,
            'title'         => $request->title,
            'description'   => $request->description,
            'location'      => $request->location,
            'priority'      => $priority,
            'status'        => 'new',
        ]);

        // Upload lampiran jika ada
        if ($request->hasFile('attachment')) {
            foreach ((array) $request->file('attachment') as $file) {
                if (!$file) continue;
                $path = $file->store('attachments', 'public');
                $ticket->attachments()->create(['file_path' => $path]);
            }
        }

        // Log penugasan
        if ($assignedTechnician) {
            TicketLog::create([
                'ticket_id' => $ticket->id,
                'user_id'   => auth()->id(),
                'status'    => 'new',
                'note'      => 'Ticket auto-assigned to technician ID: ' . $assignedTechnician,
            ]);
        }

        return redirect()
            ->route('user.tickets.index')
            ->with('success', 'Ticket berhasil dibuat' . ($assignedTechnician ? ' dan di-assign ke teknisi.' : ', menunggu penugasan.'));
    }


    public function show(Ticket $ticket)
    {
        $ticket->load([
            'user',
            'category',
            'department.directorate',
            'logs.user',
            'attachments',
            'technician'
        ]);

        return view('admin.tickets.show', compact('ticket'));
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $request->validate([
            'status' => 'required|in:new,on_going,resolved',
            'note'   => 'required|string',
        ]);

        $ticket->update([
            'status' => $request->status,
        ]);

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
