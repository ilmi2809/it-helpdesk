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
     * (View terbaru sudah ambil tree kategori via endpoint JSON, jadi tidak perlu inject $categories)
     */
    public function create()
    {
        return view('user.tickets.create');
    }

    /**
     * Simpan tiket baru + auto assign teknisi sesuai kategori.
     * Priority diambil otomatis dari Category->priority (priorities table).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'        => ['required','string','max:255'],
            'category_id'  => ['required','exists:categories,id'],
            // 'priority'    => dihapus —> priority diambil dari category
            'description'  => ['required','string'],
            'location'     => ['required','string','max:255'],

            // Attachment rules: max 10MB/file, tipe umum
            'attachment'   => ['nullable','array'],
            'attachment.*' => ['nullable','file','max:10240', 'mimetypes:image/jpeg,image/png,image/gif,image/webp,application/pdf'],
        ]);

        // Ambil kategori sekaligus relasi priority
        $category = Category::with('priority')->findOrFail((int) $data['category_id']);

        // Tentukan priority tiket dari kategori
        $ticketPriority = $this->mapPriorityNameToTicketValue(optional($category->priority)->name);

        $ticket = Ticket::create([
            'ticket_number' => 'TCK-' . now()->format('YmdHis'),
            'user_id'       => auth()->id(),
            'category_id'   => (int) $data['category_id'],
            'title'         => $data['title'],
            'description'   => $data['description'],
            'location'      => $data['location'],
            'status'        => 'new',
        ]);

        // Upload lampiran ke disk 'public' (path relatif "attachments/xxx.ext")
        if ($request->hasFile('attachment')) {
            foreach ($request->file('attachment') as $file) {
                if (!$file) continue;

                $path = $file->store('attachments', 'public');
                $ticket->attachments()->create(['file_path' => $path]);
            }
        }

        // Auto-assign teknisi berdasarkan kategori (langsung pada kategori, fallback ke parent)
        $category = Category::with('parent')->find($ticket->category_id);

        // NOTE: sesuaikan query kandidat teknisi dengan skema relasi Anda
        $candidateIds = method_exists($category, 'users')
            ? ($category->users()->technicians()->pluck('users.id')->all() ?? [])
            : [];

        if (empty($candidateIds) && $category?->parent && method_exists($category->parent, 'users')) {
            $candidateIds = $category->parent->users()->technicians()->pluck('users.id')->all() ?? [];
        }

        if (!empty($candidateIds)) {
            // Pilih teknisi dengan beban tiket aktif paling sedikit
            $loadMap = [];
            foreach ($candidateIds as $uid) {
                $loadMap[$uid] = Ticket::where('assignee_id', $uid)
                    ->whereNotIn('status', ['resolved', 'cancelled'])
                    ->count();
            }
            asort($loadMap);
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
        abort_if($ticket->user_id !== auth()->id(), 403);

        $ticket->load([
            'assignee:id,name',
            'user:id,name',
            'category:id,name,parent_id,priority_id',
            'category.priority:id,name,response_time_minutes',
            'logs.user:id,name',
            'attachments',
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

    /**
     * Map nama priority dari tabel priorities ke nilai kolom tickets.priority.
     * Ubah mapping ini jika kolom tickets.priority Anda sudah mendukung 'critical'.
     */
    private function mapPriorityNameToTicketValue(?string $name): string
    {
        $n = strtolower(trim($name ?? ''));

        // Jika kolom tickets.priority HANYA low|medium|high:
        return match ($n) {
            'critical' => 'high',     // fallback ke 'high' jika 'critical' belum didukung
            'high'     => 'high',
            'moderate' => 'medium',
            'medium'   => 'medium',
            'low'      => 'low',
            default    => 'medium',   // default aman
        };

        // Jika kolom tickets.priority juga mendukung 'critical', gunakan:
        // return in_array($n, ['critical','high','moderate','medium','low'], true)
        //     ? ($n === 'moderate' ? 'medium' : $n)
        //     : 'medium';
    }
}
