<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Ticket;

class AgentDashboardController extends Controller
{
    public function index()
    {
        $newCount = Ticket::where('status', Ticket::STATUS_NEW)->count();
        $onGoingCount = Ticket::where('status', Ticket::STATUS_ON_GOING)->count();
        $resolvedCount = Ticket::where('status', Ticket::STATUS_RESOLVED)->count();
        $totalCount = Ticket::count();

        $latestTickets = Ticket::latest()->take(5)->get();

        return view('agent.dashboard', compact(
            'newCount',
            'onGoingCount',
            'resolvedCount',
            'totalCount',
            'latestTickets'
        ));
    }
}
