<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Ticket;
use App\Models\TicketLog;

class TechnicianTicketController extends Controller
{
    public function index()
    {
        $tickets = Ticket::where('assignee_id', Auth::id())->latest()->paginate(10);
        return view('technician.tickets.index', compact('tickets'));
    }

    public function show(Ticket $ticket)
    {
        $this->authorizeAssignee($ticket);

        $ticket->load('category', 'logs', 'attachments');
        return view('technician.tickets.show', compact('ticket'));
    }

    public function update(Request $request, Ticket $ticket)
    {
        $this->authorizeAssignee($ticket);

        $request->validate([
            'status'   => 'required|in:' . Ticket::STATUS_ON_GOING . ',' . Ticket::STATUS_RESOLVED,
            'priority' => 'required|in:low,medium,high',
        ]);

        DB::transaction(function () use ($request, $ticket) {
            $ticket->update($request->only('status', 'priority'));

            TicketLog::create([
                'ticket_id' => $ticket->id,
                'user_id'   => Auth::id(),
                'status'    => $ticket->status,
                'note'      => 'Ticket updated by technician.',
            ]);
        });

        return back()->with('success', 'Ticket updated');
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $this->authorizeAssignee($ticket);

        $request->validate(['note' => 'required|string']);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'user_id'   => Auth::id(),
            'status'    => $ticket->status,
            'note'      => $request->note,
        ]);

        return back()->with('success', 'Reply added.');
    }

    private function authorizeAssignee(Ticket $ticket): void
    {
        abort_unless((int) $ticket->assignee_id === (int) Auth::id(), 403);
    }
}
