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
                'category:id,name,parent_id,priority_id',
                'category.priority:id,name,response_time_minutes',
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

    // App\Http\Controllers\Technician\TechnicianTicketController.php

    public function show(Ticket $ticket)
    {
        // hanya assignee yang boleh lihat
        abort_unless($ticket->assignee_id === Auth::id(), 403);

        // TechnicianTicketController@show
        $ticket->load([
            'user:id,name',
            'assignee:id,name',
            'attachments',
            'logs.user:id,name',
            'category:id,name,parent_id,priority_id',
            'category.priority:id,name,response_time_minutes',
            'category.parent:id,name,priority_id',
            'category.parent.priority:id,name,response_time_minutes',
        ]);


        // tidak perlu hitung di controller — blade pakai $ticket->effective_priority & $ticket->response_deadline
        return view('technician.tickets.show', compact('ticket'));
    }



    public function confirm(Ticket $ticket)
    {
        abort_unless($ticket->assignee_id === Auth::id(), 403);
        if ($ticket->status !== 'new') {
            return back()->with('error', 'Tiket sudah diproses.');
        }

        // opsional: sinkronkan kolom tickets.priority sesuai kategori (jaga-jaga)
        $prioName = optional($ticket->category->priority)->name;
        if ($prioName) {
            $ticket->priority = match (strtolower($prioName)) {
                'critical' => 'high',   // fallback bila kolom ticket belum dukung 'critical'
                'high'     => 'high',
                'moderate' => 'medium',
                'medium'   => 'medium',
                'low'      => 'low',
                default    => $ticket->priority,
            };
        }

        $ticket->status = 'on_going';
        $ticket->save();

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'user_id'   => Auth::id(),
            'status'    => 'on_going',
            'note'      => 'Technician confirmed and started handling the ticket.',
        ]);

        return back()->with('success', 'Tiket dikonfirmasi dan mulai diproses.');
    }

    public function update(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->assignee_id === Auth::id(), 403);

        $data = $request->validate([
            'status' => 'required|in:on_going,resolved',
            'note'   => 'nullable|string|max:2000',
        ]);

        $before = $ticket->status;

        $ticket->update([
            'status' => $data['status'],
            // priority TIDAK boleh diubah dari sini
        ]);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'user_id'   => Auth::id(),
            'status'    => 'updated',
            'note'      => $data['note'] ?? sprintf(
                "Technician updated ticket. Status: %s → %s",
                $before,
                $data['status']
            ),
        ]);

        return back()->with('success', 'Ticket updated.');
    }

    public function reply(Request $request, Ticket $ticket)
    {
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
