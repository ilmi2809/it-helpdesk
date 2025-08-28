<?php

namespace App\Support;

use App\Models\{Ticket, CategorySla, Priority};
use Illuminate\Support\Arr;

class SlaResolver
{
    /**
     * Kembalikan menit target resolve untuk ticket.
     * Precedence: sla_policies -> category_slas -> priorities
     */
    public static function resolveMinutesFor(Ticket $ticket): ?int
    {
        // 1) contoh lookup sla_policies (aktifkan jika kamu pakai tabel ini)
        if (class_exists(\App\Models\SlaPolicy::class)) {
            $policy = \App\Models\SlaPolicy::where('category_id', $ticket->category_id ?? null)
                ->when($ticket->priority_id, fn($q) => $q->where('priority_id', $ticket->priority_id))
                ->first();
            if ($policy && $policy->resolve_time_minutes) {
                return (int) $policy->resolve_time_minutes;
            }
        }

        // 2) override per kategori (opsional)
        if (class_exists(CategorySla::class)) {
            $catSla = CategorySla::where('category_id', $ticket->category_id ?? null)->first();
            if ($catSla && $catSla->resolve_minutes) {
                return (int) $catSla->resolve_minutes;
            }
        }

        // 3) default by priority
        if ($ticket->priority_id && class_exists(\App\Models\Priority::class)) {
            $prio = Priority::find($ticket->priority_id);
            if ($prio && $prio->resolve_time_minutes) {
                return (int) $prio->resolve_time_minutes;
            }
        }

        return null; // fallback: biarkan null jika tak ada aturan
    }
}
