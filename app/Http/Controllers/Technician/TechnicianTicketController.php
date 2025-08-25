<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Ticket;
use App\Models\TicketLog;

class TechnicianTicketController extends Controller
{
    public function index(Request $request)
    {
        $userId = Auth::id();
        $tab = $request->string('tab')->lower() ?: 'all';
        $q   = trim($request->string('q')->toString());

        $tickets = Ticket::with([
                'category:id,name,parent_id',
                'assignee:id,name',
            ])
            ->where('assignee_id', $userId)
            ->when($tab === 'new', fn($q) => $q->where('status', 'new'))
            ->when($tab === 'on_going', fn($q) => $q->where('status', 'on_going'))
            ->when($tab === 'resolved', fn($q) => $q->where('status', 'resolved'))
            ->when($tab === 'today', fn($q) => $q->whereDate('created_at', now()->toDateString()))
            ->when($q, function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('ticket_number', 'like', "%{$q}%")
                          ->orWhere('title', 'like', "%{$q}%")
                          ->orWhere('description', 'like', "%{$q}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('technician.tickets.index', compact('tickets'));
    }

    public function show(Ticket $ticket)
    {
        // authorize: hanya assignee yang boleh lihat
        abort_unless($ticket->assignee_id === Auth::id(), 403);

        $ticket->load([
            'user:id,name',
            'category:id,name,parent_id',
            'assignee:id,name',
            'attachments',
            'logs.user:id,name',
        ]);

        return view('technician.tickets.show', compact('ticket'));
    }

    public function update(Request $request, Ticket $ticket)
    {
        // authorize
        abort_unless($ticket->assignee_id === Auth::id(), 403);

        $data = $request->validate([
            'status'   => 'required|in:new,on_going,resolved',
            'priority' => 'required|in:low,medium,high',
            'note'     => 'nullable|string|max:2000',
        ]);

        $before = [
            'status'   => $ticket->status,
            'priority' => $ticket->priority,
        ];

        $ticket->update([
            'status'   => $data['status'],
            'priority' => $data['priority'],
        ]);

        // catat log konsisten (status + note)
        TicketLog::create([
            'ticket_id' => $ticket->id,
            'user_id'   => Auth::id(),
            'status'    => 'updated',
            'note'      => $data['note'] ?? sprintf(
                "Technician updated ticket. Status: %s → %s; Priority: %s → %s",
                $before['status'],
                $data['status'],
                $before['priority'],
                $data['priority']
            ),
        ]);

        return back()->with('success', 'Ticket updated.');
    }

    public function reply(Request $request, Ticket $ticket)
    {
        // authorize
        abort_unless($ticket->assignee_id === Auth::id(), 403);

        $validated = $request->validate([
            'message' => 'required|string|max:3000',
        ]);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'user_id'   => Auth::id(),
            'status'    => 'comment',
            'note'      => $validated['message'],
        ]);

        return back()->with('success', 'Reply added.');
    }
}
