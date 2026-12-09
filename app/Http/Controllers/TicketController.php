<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\Category;

class TicketController extends Controller
{
    /**
     * Daftar tiket milik user yang login.
     */
    public function index(Request $request)
    {
        $query = Ticket::with('user')->where('user_id', auth()->id());

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('ticket_number', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->time === 'this_week') {
            $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        }

        $tickets = $query->latest()->paginate(10);

        return view('user.tickets.index', compact('tickets'));
    }

    /**
     * Formulir untuk user membuat tiket.
     */
    public function create()
    {
        $categories = Category::all();
        return view('user.tickets.create', compact('categories'));
    }

    /**
     * Menyimpan tiket baru dari user.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title'        => 'required|string',
            'category_id'  => 'required|exists:categories,id',
            'priority'     => 'required|in:high,medium,low',
            'description'  => 'required|string',
            'location'     => 'nullable|string',
            'attachment.*' => 'nullable|file|max:10240|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,txt',
        ]);

        DB::transaction(function () use ($request) {
            $ticket = Ticket::create([
                // unique placeholder; replaced below with a number built from the id
                'ticket_number' => 'TMP-' . uniqid('', true),
                'user_id'       => auth()->id(),
                'category_id'   => $request->category_id,
                'title'         => $request->title,
                'description'   => $request->description,
                'location'      => $request->location,
                'priority'      => $request->priority,
                'status'        => Ticket::STATUS_NEW,
            ]);
            $ticket->update(['ticket_number' => 'TCK-' . now()->format('Ymd') . '-' . $ticket->id]);

            foreach ($request->file('attachment', []) as $file) {
                $ticket->attachments()->create(['file_path' => $file->store('attachments')]);
            }
        });

        return redirect()->route('user.tickets.index')->with('success', 'Ticket berhasil dibuat.');
    }

    /**
     * Download a ticket attachment: ticket owner, assigned technician, agents and admins only.
     */
    public function downloadAttachment(TicketAttachment $attachment)
    {
        $user = auth()->user();
        $ticket = $attachment->ticket;

        abort_unless(
            in_array($user->role, ['admin', 'helpdesk_agent'], true)
                || (int) $ticket->user_id === (int) $user->id
                || (int) $ticket->assignee_id === (int) $user->id,
            403
        );

        abort_unless(Storage::exists($attachment->file_path), 404);

        return Storage::download($attachment->file_path);
    }
}
