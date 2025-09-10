<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Ticket;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Dashboard untuk Admin.
     */
    public function index(Request $request)
    {
        $now        = Carbon::now();
        $today      = $now->copy()->startOfDay();
        $yesterday  = $today->copy()->subDay();
        $since7d    = $today->copy()->subDays(7);
        $since30d   = $today->copy()->subDays(30);

        // --- Kartu angka atas ---
        // Tiket dibuat hari ini & kemarin (untuk growth)
        $ticketsToday     = Ticket::whereDate('created_at', $today)->count();
        $ticketsYesterday = Ticket::whereDate('created_at', $yesterday)->count();

        // Open tickets = belum selesai & belum dibatalkan
        $openTickets = Ticket::whereNotIn('status', ['resolved', 'cancelled'])->count();

        // Tiket diselesaikan hari ini
        $resolvedTickets = Ticket::whereDate('resolved_at', $today)->count();

        // SLA breach (aktif saat ini): yang sudah lewat due tapi belum selesai
        $slaBreached = Ticket::whereNull('resolved_at')
            ->whereNotNull('resolve_due_at')
            ->where('resolve_due_at', '<', $now)
            ->count();

        // --- Tickets by Category (parent) - last 7 days ---
        // Hitung per parent category (kalau tidak ada parent, parent = dirinya)
        $parentCategoryStats = Category::query()
            ->leftJoin('categories as p', 'p.id', '=', 'categories.parent_id')
            ->leftJoin('tickets as t', 't.category_id', '=', 'categories.id')
            ->where(function ($q) use ($since7d) {
                $q->whereNull('t.id')
                  ->orWhereDate('t.created_at', '>=', $since7d);
            })
            ->groupBy(DB::raw('COALESCE(p.id, categories.id)'), DB::raw('COALESCE(p.name, categories.name)'))
            ->selectRaw('COALESCE(p.id, categories.id) as parent_id, COALESCE(p.name, categories.name) as parent_name, COUNT(t.id) as total')
            ->orderByDesc('total')
            ->get();

        $maxParentTotal = $parentCategoryStats->max('total') ?: 0;
        $sumParentTotal = $parentCategoryStats->sum('total');

        // --- SLA Compliance - last 30 days (resolves only) ---
        // Definisi:
        //   compliant     = resolved_at ada & (is_resolve_breached = false OR resolved_at <= resolve_due_at OR resolve_due_at null)
        //   nonCompliant  = resolved_at ada & (is_resolve_breached = true  OR resolved_at >  resolve_due_at)
        $resolvedLast30 = Ticket::whereNotNull('resolved_at')
            ->where('resolved_at', '>=', $since30d);

        $compliant = (clone $resolvedLast30)
            ->where(function ($q) {
                $q->where('is_resolve_breached', false)
                  ->orWhereNull('resolve_due_at')
                  ->orWhereColumn('resolved_at', '<=', 'resolve_due_at');
            })
            ->count();

        $nonCompliant = (clone $resolvedLast30)
            ->where(function ($q) {
                $q->where('is_resolve_breached', true)
                  ->orWhereColumn('resolved_at', '>', 'resolve_due_at');
            })
            ->count();

        $slaBase   = max(1, $compliant + $nonCompliant);
        $slaRate   = (int) round($compliant * 100 / $slaBase);

        // Bandingkan dengan 30 hari sebelumnya → growth %
        $prevStart = $since30d->copy()->subDays(30);
        $prevEnd   = $since30d->copy()->subSecond();

        $prevResolved = Ticket::whereNotNull('resolved_at')
            ->whereBetween('resolved_at', [$prevStart, $prevEnd]);

        $prevCompliant = (clone $prevResolved)
            ->where(function ($q) {
                $q->where('is_resolve_breached', false)
                  ->orWhereNull('resolve_due_at')
                  ->orWhereColumn('resolved_at', '<=', 'resolve_due_at');
            })
            ->count();

        $prevNonCompliant = (clone $prevResolved)
            ->where(function ($q) {
                $q->where('is_resolve_breached', true)
                  ->orWhereColumn('resolved_at', '>', 'resolve_due_at');
            })
            ->count();

        $prevBase = max(1, $prevCompliant + $prevNonCompliant);
        $prevRate = (int) round($prevCompliant * 100 / $prevBase);
        $slaGrowth = $prevRate === 0 ? 0 : ($slaRate - $prevRate); // delta poin persen

        // --- Weekly tickets & growth (7d terakhir vs 7d sebelumnya) ---
        $weeklyTicketTotal = Ticket::where('created_at', '>=', $since7d)->count();
        $prev7Start = $since7d->copy()->subDays(7);
        $prev7End   = $since7d->copy()->subSecond();
        $prevWeekly = Ticket::whereBetween('created_at', [$prev7Start, $prev7End])->count();
        $weeklyGrowth = $prevWeekly > 0
            ? (int) round((($weeklyTicketTotal - $prevWeekly) / $prevWeekly) * 100)
            : 0;

        // Growth untuk kartu "Tickets Today"
        $todayGrowth = $ticketsYesterday > 0
            ? (int) round((($ticketsToday - $ticketsYesterday) / $ticketsYesterday) * 100)
            : 0;

        return view('admin.dashboard.index', compact(
            'ticketsToday',
            'ticketsYesterday',
            'todayGrowth',
            'openTickets',
            'resolvedTickets',
            'slaBreached',
            'parentCategoryStats',
            'maxParentTotal',
            'sumParentTotal',
            'slaRate',
            'compliant',
            'nonCompliant',
            'weeklyTicketTotal',
            'weeklyGrowth',
            'slaGrowth'
        ));
    }

    /**
     * Dashboard untuk User (Pelapor).
     */
    public function user()
    {
        $user = auth()->user();

        $totalTickets = Ticket::where('user_id', $user->id)->count();

        $totalAssigned = Ticket::where('user_id', $user->id)->whereNotNull('assignee_id')->count();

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
