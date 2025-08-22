<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;

class AgentTicketController extends Controller
{
    public function index()
    {
        $tickets = Ticket::latest()->paginate(10);
        return view('agent.tickets.index', compact('tickets'));
    }

    public function show(Ticket $ticket)
    {
        $ticket->load(['user', 'category', 'assignee', 'logs', 'attachments']);

        $technicians = User::technicians()
            ->whereHas('categories', function ($q) use ($ticket) {
             $q->where('categories.id', $ticket->category_id);
             })
             ->get()
            ->map(function ($tech) {
                $tech->available_in = 'Available in ' . rand(10, 240) . ' minutes'; // Simulasi
                return $tech;
            })
            ->sortBy('available_in');

        return view('agent.tickets.show', compact('ticket', 'technicians'));
    }

    public function assign(Request $request, Ticket $ticket)
    {
        $request->validate([
            'assignee_id' => 'required|exists:users,id',
        ]);

        $ticket->update([
            'assignee_id' => $request->assignee_id,
        ]);

        return redirect()
            ->route('agent.tickets.show', $ticket->id)
            ->with('success', 'Technician has been successfully assigned.');
    }

    public function manualAssign(Ticket $ticket)
    {
        // Dapatkan daftar teknisi sesuai kategori dan urut berdasarkan availability
        $technicians = User::where('role', 'technician')
            ->get()
            ->map(function ($tech) {
                // Simulasi waktu available (ganti dengan real logic kalau sudah ada)
                $tech->available_in = 'Available in ' . rand(10, 120) . ' minutes';
                return $tech;
            })
            ->sortBy('available_in');

        return view('agent.tickets.manual-assign', compact('ticket', 'technicians'));
    }

    public function storeAssign(Request $request, Ticket $ticket)
    {
        $request->validate([
            'assignee_id' => 'required|exists:users,id',
        ]);

        $ticket->update([
            'assignee_id' => $request->assignee_id,
        ]);

        $ticket->logs()->create([
            'status' => 'Assigned by Agent',
            'user_id' => auth()->id(),
        ]);

        $ticket->assignee_id = $request->assignee_id;
        $ticket->status = 'On-Going';
        $ticket->save();

        return redirect()->route('agent.tickets.show', $ticket->id)
            ->with('success', 'Technician has been successfully assigned.');
    }

    public function manualList()
    {
        $tickets = Ticket::whereNull('assignee_id')->orderBy('created_at', 'desc')->paginate(10);
        return view('agent.tickets.manual-list', compact('tickets'));
    }

}
