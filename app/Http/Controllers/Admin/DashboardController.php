<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Ticket;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Dashboard untuk Admin.
     */
    public function index()
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        // Tiket hari ini & kemarin
        $ticketsToday = Ticket::whereDate('created_at', $today)->count();
        $ticketsYesterday = Ticket::whereDate('created_at', $yesterday)->count();

        // Status tiket
        $openTickets = Ticket::where('status', Ticket::STATUS_ON_GOING)->count();
        $resolvedTickets = Ticket::where('status', Ticket::STATUS_RESOLVED)->count();

        // is_sla_breached is set by Ticket when a ticket is resolved.
        $slaBreached = Ticket::where('status', Ticket::STATUS_RESOLVED)
            ->where('is_sla_breached', true)
            ->count();
        $compliant = $resolvedTickets - $slaBreached;
        $nonCompliant = $slaBreached;
        $slaRate = $resolvedTickets > 0 ? round($compliant / $resolvedTickets * 100) : null;

        // Tiket minggu ini & minggu lalu
        $weeklyTicketTotal = Ticket::whereBetween('created_at', [
            now()->subDays(6)->startOfDay(),
            now()->endOfDay()
        ])->count();

        $lastWeekTotal = Ticket::whereBetween('created_at', [
            now()->subDays(13)->startOfDay(),
            now()->subDays(7)->endOfDay()
        ])->count();

        // Growth minggu ini dibanding minggu lalu
        $weeklyGrowth = $lastWeekTotal > 0
            ? round((($weeklyTicketTotal - $lastWeekTotal) / $lastWeekTotal) * 100)
            : 0;

        // Data per kategori
        $categoryData = Category::withCount('tickets')->get();

        return view('admin.dashboard.index', compact(
            'ticketsToday',
            'ticketsYesterday',
            'openTickets',
            'resolvedTickets',
            'slaBreached',
            'categoryData',
            'slaRate',
            'compliant',
            'nonCompliant',
            'weeklyTicketTotal',
            'weeklyGrowth'
        ));
    }

    /**
     * Dashboard untuk User (Pelapor).
     */
    public function user()
    {
        $user = auth()->user();

        $totalTickets = Ticket::where('user_id', $user->id)->count();

        $totalAssigned = Ticket::where('user_id', $user->id)
            ->whereNotNull('assignee_id')
            ->count();

        $tickets = Ticket::where('user_id', $user->id)
            ->with(['assignee'])
            ->latest()
            ->take(5)
            ->get();

        return view('user.dashboard', compact(
            'totalTickets',
            'totalAssigned',
            'tickets'
        ));
    }
}
