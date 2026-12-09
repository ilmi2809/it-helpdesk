<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AgentTicketController extends Controller
{
    public function index()
    {
        $tickets = Ticket::with('user')->latest()->paginate(10);
        return view('agent.tickets.index', compact('tickets'));
    }

    public function show(Ticket $ticket)
    {
        $ticket->load(['user', 'category', 'assignee', 'logs.user', 'attachments']);

        // Least busy technicians first.
        $technicians = User::where('role', User::ROLE_TECHNICIAN)
            ->withCount(['assignedTickets as open_tickets_count' => function ($q) {
                $q->where('status', '!=', Ticket::STATUS_RESOLVED);
            }])
            ->orderBy('open_tickets_count')
            ->orderBy('name')
            ->get();

        return view('agent.tickets.show', compact('ticket', 'technicians'));
    }

    public function storeAssign(Request $request, Ticket $ticket)
    {
        $request->validate([
            'technician_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', User::ROLE_TECHNICIAN),
            ],
        ]);

        DB::transaction(function () use ($request, $ticket) {
            $ticket->update([
                'assignee_id' => $request->technician_id,
                'status'      => Ticket::STATUS_ON_GOING,
            ]);

            $ticket->logs()->create([
                'status'  => Ticket::STATUS_ON_GOING,
                'note'    => 'Assigned by Agent',
                'user_id' => auth()->id(),
            ]);
        });

        return redirect()->route('agent.tickets.show', $ticket)
            ->with('success', 'Technician has been successfully assigned.');
    }

    public function manualList()
    {
        $tickets = Ticket::whereNull('assignee_id')->latest()->paginate(10);
        return view('agent.tickets.manual-list', compact('tickets'));
    }
}
