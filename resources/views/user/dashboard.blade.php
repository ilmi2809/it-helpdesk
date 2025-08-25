@extends('layouts.app')

@section('content')
<div class="px-6 py-6 space-y-8">
    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
        <p class="text-sm text-gray-500">Ringkasan tiket Anda & progress terbaru</p>
    </div>

    {{-- Stat Cards (compact, clean) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        {{-- Total Tickets --}}
        <div class="bg-white border border-gray-100 rounded-lg p-4 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-gray-100 text-gray-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M20 6H4v2h16V6zM4 10h16v2H4v-2zm0 4h10v2H4v-2z"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <p class="text-[11px] tracking-wide uppercase text-gray-500">Total Tickets</p>
                    <p class="text-3xl font-semibold text-gray-900 leading-tight">{{ $totalTickets }}</p>
                </div>
            </div>
        </div>

        {{-- Assigned Tickets --}}
        <div class="bg-white border border-gray-100 rounded-lg p-4 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-gray-100 text-gray-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 12c2.21 0 4-1.79 4-4S14.21 4 12 4 8 5.79 8 8s1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <p class="text-[11px] tracking-wide uppercase text-gray-500">Assigned Tickets</p>
                    <p class="text-3xl font-semibold text-gray-900 leading-tight">{{ $totalAssigned }}</p>
                </div>
            </div>
        </div>

        {{-- (Opsional) Open (non-resolved) --}}
        @php
            $openCount = ($openCount ?? null) ?? (\App\Models\Ticket::where('user_id', auth()->id())->whereIn('status',['new','on_going'])->count());
        @endphp
        <div class="bg-white border border-gray-100 rounded-lg p-4 shadow-sm hidden lg:block">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-gray-100 text-gray-600 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <p class="text-[11px] tracking-wide uppercase text-gray-500">Open Tickets</p>
                    <p class="text-3xl font-semibold text-gray-900 leading-tight">{{ $openCount }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Tickets --}}
    <div class="bg-white border border-gray-100 rounded-xl shadow-sm">
        <div class="px-5 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-900">Recent Tickets</h2>
            <p class="text-sm text-gray-500">Tiket terbaru yang Anda buat</p>
        </div>

        <div class="divide-y">
            @forelse($tickets as $ticket)
                @php
                    // dot warna SESUAI PRIORITY
                    $priorityDot = match(strtolower($ticket->priority)) {
                        'high'   => 'bg-red-500',
                        'medium' => 'bg-yellow-400',
                        'low'    => 'bg-green-500',
                        default  => 'bg-gray-400'
                    };

                    // badge status yang konsisten
                    $statusClass = match(strtolower($ticket->status)) {
                        'new'       => 'bg-amber-100 text-amber-700',
                        'on_going'  => 'bg-blue-100 text-blue-700',
                        'resolved'  => 'bg-green-100 text-green-700',
                        'cancelled' => 'bg-red-100 text-red-700',
                        default     => 'bg-gray-100 text-gray-700'
                    };
                @endphp

                <div class="px-5 py-4 flex justify-between items-start hover:bg-gray-50 transition">
                    <div class="pr-6 flex-1">
                        {{-- Header --}}
                        <div class="flex items-center mb-1">
                            <span class="w-2.5 h-2.5 rounded-full {{ $priorityDot }} mr-2"></span>
                            <span class="text-sm font-medium text-gray-700">#{{ $ticket->ticket_number }}</span>
                        </div>

                        {{-- Title & Desc --}}
                        <p class="text-sm font-semibold text-gray-900">{{ $ticket->title }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ Str::limit($ticket->description, 100) }}</p>

                        {{-- Badges --}}
                        <div class="mt-2 flex flex-wrap gap-2 text-xs">
                            <span class="px-2 py-0.5 rounded-full {{ $statusClass }}">
                                {{ ucfirst($ticket->status) }}
                            </span>
                            @if($ticket->assignee)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">
                                    {{ $ticket->assignee->name }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex-shrink-0 text-right">
                        <p class="text-xs text-gray-400 mb-2">{{ $ticket->created_at->format('d M Y, H:i') }}</p>
                        <a href="{{ route('user.tickets.show', $ticket->id) }}"
                           class="text-red-600 text-sm font-medium hover:underline">
                            Open →
                        </a>
                    </div>
                </div>
            @empty
                <div class="px-6 py-10 text-center text-gray-500 text-sm">
                    Anda belum membuat tiket apapun.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
