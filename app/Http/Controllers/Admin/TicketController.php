<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Ticket;
use App\Models\TicketLog;

class TicketController extends Controller
{
    /**
     * Menampilkan daftar tiket (admin).
     */
    public function index(Request $request)
    {
        $query = Ticket::with('user');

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

        return view('admin.tickets.index', compact('tickets'));
    }

    /**
     * Menampilkan detail tiket.
     */
    public function show(Ticket $ticket)
    {
        $ticket->load([
            'user',
            'category',
            'department.directorate',
            'logs.user',
            'attachments',
        ]);

        return view('admin.tickets.show', compact('ticket'));
    }

    /**
     * Menyimpan balasan tiket dari admin.
     */
    public function reply(Request $request, Ticket $ticket)
    {
        $request->validate([
            'status' => 'required|in:' . implode(',', Ticket::STATUSES),
            'note'   => 'required|string',
        ]);

        DB::transaction(function () use ($request, $ticket) {
            $ticket->update(['status' => $request->status]);

            TicketLog::create([
                'ticket_id' => $ticket->id,
                'user_id'   => auth()->id(),
                'status'    => $request->status,
                'note'      => $request->note,
            ]);
        });

        return redirect()->route('admin.tickets.show', $ticket)
                         ->with('success', 'Reply submitted!');
    }
}
