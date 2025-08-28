<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Ticket;
use App\Support\SlaResolver;

class BackfillResolveDue extends Command
{
    protected $signature = 'tickets:backfill-resolve-due {--dry-run}';
    protected $description = 'Hitung & isi resolve_due_at untuk tiket yang belum memiliki nilai';

    public function handle(): int
    {
        $count = 0;

        Ticket::whereNull('resolve_due_at')
            ->whereNull('resolved_at')
            ->chunkById(200, function ($tickets) use (&$count) {
                foreach ($tickets as $t) {
                    $minutes = SlaResolver::resolveMinutesFor($t);
                    if ($minutes) {
                        $t->resolve_due_at = now()->addMinutes($minutes);
                        if (!$this->option('dry-run')) $t->save();
                        $count++;
                    }
                }
            });

        $this->info("Updated {$count} tickets.");
        return self::SUCCESS;
    }
}
