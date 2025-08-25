<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\Category;
use App\Models\User;

class TicketController extends Controller
{
    /**
     * List tiket milik user yang login.
     */
    public function index(Request $request)
    {
        $tickets = Ticket::with([
                'assignee:id,name',
                'category:id,name,parent_id',
                'category.parent:id,name',
            ])
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(10);

        return view('user.tickets.index', compact('tickets'));
    }

    /**
     * Form create tiket.
     */
    public function create()
    {
        // Kategori beserta child untuk dropdown (opsional di view)
        $categories = Category::with('children')->orderBy('name')->get();

        return view('user.tickets.create', compact('categories'));
    }

    /**
     * Simpan tiket baru + auto assign teknisi sesuai kategori.
     * (Diperbarui: handling attachment -> simpan ke disk 'public' dengan path relatif 'attachments/...').
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'        => ['required','string','max:255'],
            'category_id'  => ['required','exists:categories,id'],
            'priority'     => ['required', Rule::in(['low','medium','high','Low','Medium','High'])],
            'description'  => ['required','string'],
            'location'     => ['required','string','max:255'],

            // === Attachment rules ===
            // - maksimal 10MB per file (10240 KB)
            // - batasi jenis umum; kamu boleh longgarkan kalau perlu
            'attachment'   => ['nullable','array'],
            'attachment.*' => ['nullable','file','max:10240', 'mimetypes:image/jpeg,image/png,image/gif,image/webp,application/pdf'],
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

        // === Upload lampiran ke disk 'public' ===
        // Catatan penting:
        // - Yang disimpan ke DB hanya path relatif "attachments/xxx.ext"
        // - Pastikan sudah menjalankan: php artisan storage:link
        if ($request->hasFile('attachment')) {
            foreach ($request->file('attachment') as $file) {
                if (!$file) continue;

                // simpan di storage/app/public/attachments
                $path = $file->store('attachments', 'public'); // e.g. "attachments/abcdef.jpg"

                // buat record TicketAttachment (relasi ada di model Ticket)
                $ticket->attachments()->create([
                    'file_path' => $path,
                ]);
            }
        }

        // === Auto-assign teknisi berdasarkan kategori ===
        $category = Category::with('parent')->find($ticket->category_id);

        // Kandidat teknisi yang terkait langsung ke kategori
        $candidateIds = $category?->users()->technicians()->pluck('users.id')->all() ?? [];

        // Fallback: pakai parent category jika kosong
        if (empty($candidateIds) && $category?->parent) {
            $candidateIds = $category->parent->users()->technicians()->pluck('users.id')->all() ?? [];
        }

        if (!empty($candidateIds)) {
            // Pilih teknisi dengan beban tiket aktif paling sedikit (status != resolved & != cancelled)
            $loadMap = [];
            foreach ($candidateIds as $uid) {
                $loadMap[$uid] = Ticket::where('assignee_id', $uid)
                    ->whereNotIn('status', ['resolved', 'cancelled'])
                    ->count();
            }
            asort($loadMap); // ascending by load
            $chosenId = array_key_first($loadMap);

            $ticket->update(['assignee_id' => $chosenId]);

            TicketLog::create([
                'ticket_id' => $ticket->id,
                'user_id'   => auth()->id(), // pencatat: user pembuat
                'status'    => 'assigned',
                'note'      => 'Auto-assigned to technician ID: '.$chosenId,
            ]);
        }

        return redirect()->route('user.tickets.index')->with('success', 'Ticket berhasil dibuat.');
    }

    /**
     * Detail tiket milik user (authorization by ownership).
     */
    public function show(Ticket $ticket)
    {
        abort_if($ticket->user_id !== auth()->id(), 403, 'Unauthorized');

        $ticket->load([
            'assignee:id,name',
            'category:id,name,parent_id',
            'category.parent:id,name',
            'logs.user:id,name',
            'attachments', // <- penting untuk galeri
        ]);

        return view('user.tickets.show', compact('ticket'));
    }

    /**
     * User membalas (menambahkan catatan) ke tiketnya sendiri.
     */
    public function reply(Request $request, Ticket $ticket)
    {
        abort_if($ticket->user_id !== auth()->id(), 403, 'Unauthorized');

        $data = $request->validate([
            'note' => ['required','string','max:2000'],
        ]);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'user_id'   => auth()->id(),
            'status'    => 'user_reply',
            'note'      => $data['note'],
        ]);

        return back()->with('success', 'Reply terkirim.');
    }

    /**
     * User membatalkan tiketnya (tidak boleh jika sudah on_going / resolved).
     */
    public function cancel(Request $request, Ticket $ticket)
    {
        abort_if($ticket->user_id !== auth()->id(), 403, 'Unauthorized');

        if (in_array($ticket->status, ['on_going', 'resolved'])) {
            return back()->with('error', 'Tiket tidak bisa dibatalkan karena sudah diproses.');
        }

        $data = $request->validate([
            'reason' => ['nullable','string','max:2000'],
        ]);

        $ticket->update(['status' => 'cancelled']);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'user_id'   => auth()->id(),
            'status'    => 'cancelled',
            'note'      => $data['reason'] ? ('User cancelled: '.$data['reason']) : 'User cancelled the ticket.',
        ]);

        return redirect()->route('user.tickets.index')->with('success', 'Tiket dibatalkan.');
    }
}
