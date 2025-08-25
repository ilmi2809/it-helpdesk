<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\Ticket;

class TechnicianDashboardController extends Controller
{
    public function index()
    {
        $userId    = Auth::id();
        $today     = now()->toDateString();
        $weekStart = now()->startOfWeek();

        $base = Ticket::where('assignee_id', $userId);

        $ticketsAssignedToday = (clone $base)->whereDate('created_at', $today)->count();
        $ticketsAssignedWeek  = (clone $base)->whereBetween('created_at', [$weekStart, now()])->count();
        $ticketsResolved      = (clone $base)->where('status', 'resolved')->count();
        $pendingTickets       = (clone $base)->where('status', '!=', 'resolved')->count();
        $slaBreaches          = (clone $base)->where('is_sla_breached', true)->count();

        return view('technician.dashboard', compact(
            'ticketsAssignedToday',
            'ticketsAssignedWeek',
            'ticketsResolved',
            'pendingTickets',
            'slaBreaches'
        ));
    }
}
