<?php

namespace App\Observers;

use App\Models\Ticket;

class TicketObserver
{
    public function creating(Ticket $ticket)
    {
        if ($ticket->category_id) {
            $category = $ticket->category;

            if ($category && $category->technicians()->exists()) {
                // Pilih teknisi random (atau bisa pakai logika load balancing)
                $technician = $category->technicians()->inRandomOrder()->first();
                $ticket->assignee_id = $technician->id;
            }
        }
    }
}
