<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AgentTicketController extends Controller
{
    public function index()
    {
        $tickets = Ticket::with(['user:id,name', 'category:id,name', 'assignee:id,name'])
            ->latest()
            ->paginate(10);

        return view('agent.tickets.index', compact('tickets'));
    }

    public function show(Ticket $ticket)
    {
        $ticket->load([
            'user:id,name',
            // penting: bawa priority_id + relasi priority agar accessor bekerja
            'category:id,name,parent_id,priority_id',
            'category.priority:id,name,response_time_minutes',
            'assignee:id,name',
            'logs.user:id,name',
            'attachments'
        ]);

        // Kandidat teknisi: yang menangani kategori ticket
        $technicians = User::technicians()
            ->with('categories:id,name')
            ->whereHas('categories', fn ($q) => $q->where('categories.id', $ticket->category_id))
            ->orderBy('name')
            ->get(['id','name']);

        // Fallback: jika kosong, ambil semua teknisi
        if ($technicians->isEmpty()) {
            $technicians = User::technicians()
                ->with('categories:id,name')
                ->orderBy('name')
                ->get(['id','name']);
        }

        // Tambahkan metrik ketersediaan (dummy); urut dari yang tercepat
        $technicians = $technicians->map(function ($tech) {
                $minutes = rand(10, 240); // TODO: ganti dengan real logic
                $tech->available_minutes = $minutes;
                $tech->available_in      = "Available in {$minutes} minutes";
                return $tech;
            })
            ->sortBy('available_minutes')
            ->values();

        return view('agent.tickets.show', compact('ticket', 'technicians'));
    }


    public function manualAssign(Ticket $ticket)
    {
        // ambil semua teknisi yang relevan (misalnya role = it_support)
        $technicians = User::where('role', 'it_support')
            ->with('categories')
            ->get()
            ->map(function ($tech) {
                // cari tiket aktif milik teknisi
                $activeTicket = Ticket::where('assignee_id', $tech->id)
                    ->whereIn('status', ['new','on_going']) // status aktif
                    ->orderByDesc('resolve_due_at')
                    ->first();
    
                if ($activeTicket && $activeTicket->resolve_due_at) {
                    $minutes = Carbon::now()->diffInMinutes($activeTicket->resolve_due_at, false);
                    $tech->availability_label = $minutes > 0
                        ? "Available in {$minutes} minutes"
                        : "Available soon";
                } else {
                    $tech->availability_label = "Available now";
                }
    
                return $tech;
            });
    
        return view('agent.tickets.assign', compact('ticket', 'technicians'));
    }

    /**
     * Simpan penugasan (boleh assign atau unassign).
     * Jangan kirim status string bebas—pakai nilai valid: new/on_going/resolved/cancelled
     */
    public function storeAssign(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'assignee_id' => ['nullable','exists:users,id'], // nullable => unassign OK
            'status'      => ['nullable','string'],          // opsional; akan dinormalisasi
            'note'        => ['nullable','string','max:2000'],
        ]);

        // Normalisasi status (jika diisi)
        if (!empty($data['status'])) {
            $normalized = Str::of($data['status'])->lower()->replace([' ', '-'], '_')->toString();
            if (!in_array($normalized, ['new','on_going','resolved','cancelled'], true)) {
                return back()->with('error', 'Status tidak valid.');
            }
            $data['status'] = $normalized;
        }

        // Update ticket: assignee (boleh null), dan status jika diberikan
        $ticket->update([
            'assignee_id' => $data['assignee_id'] ?? null,
            ...(!empty($data['status']) ? ['status' => $data['status']] : []),
        ]);

        // Tulis log yang rapi
        $logStatus = isset($data['assignee_id'])
            ? (!empty($data['status']) ? $data['status'] : 'assigned')
            : 'unassigned';

        $note = $data['note']
            ?? (isset($data['assignee_id'])
                ? "Assigned to technician ID: {$data['assignee_id']}"
                : 'Ticket unassigned');

        $ticket->logs()->create([
            'user_id' => auth()->id(),
            'status'  => $logStatus,
            'note'    => $note,
        ]);

        return redirect()
            ->route('agent.tickets.show', $ticket->id)
            ->with('success', 'Penugasan berhasil diperbarui.');
    }

    public function manualList()
    {
        $tickets = Ticket::with(['user:id,name', 'category:id,name'])
            ->whereNull('assignee_id')
            ->latest()
            ->paginate(10);

        return view('agent.tickets.manual-list', compact('tickets'));
    }

    /**
     * (Opsional) endpoint sederhana assign dari form lama.
     * Disarankan pakai storeAssign di atas.
     */
    public function assign(Request $request, Ticket $ticket)
    {
        $request->validate(['assignee_id' => ['required','exists:users,id']]);

        $ticket->update(['assignee_id' => $request->assignee_id]);

        $ticket->logs()->create([
            'user_id' => auth()->id(),
            'status'  => 'assigned',
            'note'    => "Assigned to technician ID: {$request->assignee_id}",
        ]);

        return redirect()
            ->route('agent.tickets.show', $ticket->id)
            ->with('success', 'Technician has been successfully assigned.');
    }
}
