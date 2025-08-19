<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\Ticket;

class TechnicianDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $today = now()->toDateString();
        $weekStart = now()->startOfWeek();

        $ticketsAssignedToday = Ticket::where('assigned_to', $user->id)
            ->whereDate('created_at', $today)
            ->count();

        $ticketsAssignedWeek = Ticket::where('assigned_to', $user->id)
            ->whereBetween('created_at', [$weekStart, now()])
            ->count();

        $ticketsResolved = Ticket::where('assigned_to', $user->id)
            ->where('status', 'resolved') // gunakan status konsisten
            ->count();

        $pendingTickets = Ticket::where('assigned_to', $user->id)
            ->where('status', '!=', 'resolved')
            ->count();

        $slaBreaches = Ticket::where('assigned_to', $user->id)
            ->where('is_sla_breached', true)
            ->count();

        return view('technician.dashboard', compact(
            'ticketsAssignedToday',
            'ticketsAssignedWeek',
            'ticketsResolved',
            'pendingTickets',
            'slaBreaches'
        ));
    }
}
