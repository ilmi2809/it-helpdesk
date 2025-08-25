@extends('layouts.app')

@section('content')
<div class="p-6 space-y-8">
    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Technician Dashboard</h1>
        <p class="text-sm text-gray-500">Welcome back, {{ auth()->user()->name }}! Here’s your daily overview.</p>
    </div>

    {{-- Metrics (beda aksen per kartu) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
        {{-- Today --}}
        <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-4 flex items-start gap-3">
            <div class="p-2 rounded-lg bg-red-50 text-red-600">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M20 6H4v2h16V6zM4 10h16v2H4v-2zm0 4h10v2H4v-2z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500">Tickets Assigned (Today)</p>
                <p class="text-xl font-semibold text-gray-900 truncate">{{ $ticketsAssignedToday }}</p>
            </div>
        </div>

        {{-- This Week --}}
        <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-4 flex items-start gap-3">
            <div class="p-2 rounded-lg bg-blue-50 text-blue-600">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M4 4h16v2H4zM4 10h16v2H4zM4 16h10v2H4z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500">Tickets Assigned (This Week)</p>
                <p class="text-xl font-semibold text-gray-900 truncate">{{ $ticketsAssignedWeek }}</p>
            </div>
        </div>

        {{-- Resolved --}}
        <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-4 flex items-start gap-3">
            <div class="p-2 rounded-lg bg-emerald-50 text-emerald-600">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500">Tickets Resolved</p>
                <p class="text-xl font-semibold text-gray-900 truncate">{{ $ticketsResolved }}</p>
            </div>
        </div>

        {{-- Pending --}}
        <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-4 flex items-start gap-3">
            <div class="p-2 rounded-lg bg-amber-50 text-amber-600">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500">Pending Tickets</p>
                <p class="text-xl font-semibold text-gray-900 truncate">{{ $pendingTickets }}</p>
            </div>
        </div>

        {{-- SLA Breaches --}}
        <div class="bg-white border border-gray-100 shadow-sm rounded-xl p-4 flex items-start gap-3">
            <div class="p-2 rounded-lg bg-fuchsia-50 text-fuchsia-600">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 8v4l3 3-1.5 1.5L10 13V8h2zM12 2C6.48 2 2 6.48 2 12s4.48 10 10 10
                10-4.48 10-10S17.52 2 12 2z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500">SLA Breaches</p>
                <p class="text-xl font-semibold text-gray-900 truncate">{{ $slaBreaches }}</p>
            </div>
        </div>
    </div>

    {{-- Resolution Performance (card gaya berbeda: header strip + tanpa shadow tebal) --}}
    <div class="bg-white border border-gray-200 rounded-xl">
        <div class="flex items-center justify-between px-4 py-3 border-b">
            <h2 class="text-sm font-semibold text-gray-800">Resolution Performance (Last 7 Days)</h2>
            <span class="text-xs text-gray-400">overview</span>
        </div>
        <div class="h-48 p-4">
            {{-- Placeholder chart area --}}
            <div class="h-full w-full rounded-lg border border-dashed border-gray-200 flex items-center justify-center text-xs text-gray-400">
                Chart (placeholder)
            </div>
        </div>
    </div>

    {{-- Alerts (dua kolom; style dibedakan) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Priority Alerts: list dengan marker warna --}}
        <div class="bg-white border border-gray-100 rounded-xl">
            <div class="px-4 py-3 border-b">
                <h3 class="font-semibold text-gray-800 text-sm">Priority Alerts</h3>
            </div>
            <ul class="p-4 space-y-3 text-sm">
                <li class="flex items-start gap-2">
                    <span class="mt-1 w-2 h-2 rounded-full bg-amber-500"></span>
                    <div>
                        <p class="text-gray-800 font-medium">Ticket #12345 · Network Outage</p>
                        <p class="text-gray-500 text-xs">Category: NETWORK • SLA: 2h</p>
                    </div>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1 w-2 h-2 rounded-full bg-red-500"></span>
                    <div>
                        <p class="text-gray-800 font-medium">Ticket #67890 · Application Error</p>
                        <p class="text-gray-500 text-xs">Category: APPLICATION • SLA: 4h</p>
                    </div>
                </li>
            </ul>
        </div>

        {{-- SLA Warnings: strip kiri berwarna, beda dari kiri --}}
        <div class="bg-white border border-gray-100 rounded-xl overflow-hidden">
            <div class="flex">
                <div class="w-1 bg-fuchsia-500"></div>
                <div class="flex-1">
                    <div class="px-4 py-3 border-b">
                        <h3 class="font-semibold text-gray-800 text-sm">SLA Warnings</h3>
                    </div>
                    <ul class="p-4 space-y-3 text-sm">
                        <li class="flex items-start gap-2">
                            <span class="mt-1 w-2 h-2 rounded-full bg-amber-400"></span>
                            <div>
                                <p class="text-gray-800 font-medium">Ticket #11223 · Printer Malfunction</p>
                                <p class="text-gray-500 text-xs">Due in 45m • Category: PRINTER</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="mt-1 w-2 h-2 rounded-full bg-rose-400"></span>
                            <div>
                                <p class="text-gray-800 font-medium">Ticket #44556 · Email Configuration</p>
                                <p class="text-gray-500 text-xs">Due in 1h 10m • Category: COMMUNICATION</p>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
