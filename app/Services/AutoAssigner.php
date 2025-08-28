<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AutoAssigner
{
    public function tryAssign(Ticket $ticket): bool
    {
        if ($ticket->assignee_id || !in_array($ticket->status, ['new','unassign'])) {
            return false;
        }

        // 🔹 PAKAI PARENT CATEGORY SAJA
        $parentCategoryId = optional($ticket->category)->parent_id;

        if (!$parentCategoryId) {
            $ticket->status = 'unassign';
            $ticket->save();
            Log::info('[AutoAssigner] Tidak ada parent category. Ticket set unassign.', [
                'ticket_id' => $ticket->id,
                'category_id' => $ticket->category_id,
            ]);
            return false;
        }

        $terminal = ['resolved','cancelled','closed'];

        $techId = $this->findIdleTechnicianId($parentCategoryId, $terminal);

        if (!$techId) {
            $ticket->status = 'unassign';
            $ticket->save();
            Log::info('[AutoAssigner] Tidak ada teknisi idle pada parent category.', [
                'ticket_id' => $ticket->id,
                'parent_category_id' => $parentCategoryId,
            ]);
            return false;
        }

        return DB::transaction(function () use ($ticket, $techId) {
            $fresh = Ticket::whereKey($ticket->id)->lockForUpdate()->first();
            if ($fresh->assignee_id) return false;

            $fresh->assignee_id = $techId;
            $fresh->status      = 'assigned';
            $fresh->save();

            if (Schema::hasColumn('users', 'last_assigned_at')) {
                DB::table('users')->where('id', $techId)->update(['last_assigned_at' => now()]);
            }

            Log::info('[AutoAssigner] Assigned', ['ticket_id' => $fresh->id, 'assignee_id' => $techId]);
            return true;
        });
    }

    /**
     * Cari 1 teknisi idle yang terdaftar di parent category.
     * - role ∈ {technician, it_support}  <-- penting!
     * - mapping via category_user (dan kamu bisa tambah orExists category_technician jika dipakai)
     */
    protected function findIdleTechnicianId(int $categoryId, array $terminalStatuses): ?int
    {
        $q = DB::table('users')->select('users.id')
            ->whereIn('users.role', ['technician','it_support'])   // <= DI SINI
            ->whereExists(function ($sub) use ($categoryId) {
                $sub->from('category_user')
                    ->whereColumn('category_user.user_id', 'users.id')
                    ->where('category_user.category_id', $categoryId);
            })
            ->whereNotExists(function ($sub) use ($terminalStatuses) {
                $sub->from('tickets')
                    ->whereColumn('tickets.assignee_id', 'users.id')
                    ->whereNotIn('tickets.status', $terminalStatuses);
            });

        if (Schema::hasColumn('users', 'last_assigned_at')) {
            $q->orderBy('users.last_assigned_at', 'asc');
        }

        $row = $q->first();

        // log debug kandidat
        Log::info('[AutoAssigner] Kandidat idle (first) pada parent category', [
            'parent_category_id' => $categoryId,
            'found_user_id'      => $row?->id,
        ]);

        return $row?->id ?? null;
    }
}
