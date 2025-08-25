@extends('layouts.app')

@section('content')
<div class="p-6 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">My Tickets</h1>
            <p class="text-base text-gray-500">Tickets assigned to you</p>
        </div>
        <a href="{{ route('technician.dashboard') }}" class="text-base text-red-600 hover:underline">← Back to Dashboard</a>
    </div>

    {{-- Search + Filters --}}
    <form method="GET" class="space-y-3">
        <div class="relative">
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Search by Ticket ID or keyword…"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 pl-10 text-base focus:outline-none focus:ring-2 focus:ring-red-100 focus:border-red-300"
            />
            <svg class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="currentColor">
                <path d="M15.5 14h-.79l-.28-.27a6.5 6.5 0 10-.71.71l.27.28v.79L20 21.5 21.5 20l-6-6zM5 10.5A5.5 5.5 0 1110.5 16 5.5 5.5 0 015 10.5z"/>
            </svg>
        </div>

        @php
            $tabs = [
                'all' => 'All',
                'new' => 'New',
                'on_going' => 'On-Going',
                'resolved' => 'Resolved',
                'today' => 'Today',
            ];
            $active = request('tab', 'all');
        @endphp

        <div class="flex flex-wrap gap-2">
            @foreach($tabs as $key => $label)
                <button
                    name="tab"
                    value="{{ $key }}"
                    class="px-4 py-2 rounded-lg text-base border
                          {{ $active === $key
                                ? 'bg-gray-900 text-white border-gray-900'
                                : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </form>

    {{-- List --}}
    <div class="space-y-4">
        @forelse($tickets as $ticket)
            @php
                $statusBadge = match(strtolower($ticket->status)) {
                    'new'       => 'bg-amber-100 text-amber-700',   // highlight kuning
                    'on_going'  => 'bg-blue-100 text-blue-700',
                    'resolved'  => 'bg-green-100 text-green-700',
                    'cancelled' => 'bg-red-100 text-red-700',
                    default     => 'bg-gray-100 text-gray-700'
                };
                $prioDot = match(strtolower($ticket->priority)) {
                    'high'   => 'bg-red-500',
                    'medium' => 'bg-yellow-400',
                    'low'    => 'bg-green-500',
                    default  => 'bg-gray-400'
                };
            @endphp

            <div class="bg-white border border-gray-100 rounded-xl p-5 hover:bg-gray-50 transition">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full {{ $prioDot }}"></span>
                            <span class="text-sm px-2 py-0.5 rounded-full {{ $statusBadge }}">
                                {{ ucfirst(str_replace('_',' ', $ticket->status)) }}
                            </span>
                            <span class="text-sm bg-purple-100 text-purple-700 px-2 py-0.5 rounded-full">
                                {{ $ticket->category->full_name ?? $ticket->category->name ?? 'No Category' }}
                            </span>
                            @if($ticket->assignee)
                                <span class="text-sm bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded-md">
                                    👨‍💻 {{ $ticket->assignee->name }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-2">
                            <div class="flex items-center gap-2 text-gray-500 text-sm">
                                <span>#{{ $ticket->ticket_number }}</span>
                                <span>•</span>
                                <span>{{ $ticket->created_at->format('d M Y, H:i') }}</span>
                            </div>
                            <h2 class="text-lg font-semibold text-gray-900 mt-1 truncate">{{ $ticket->title }}</h2>
                            <p class="text-base text-gray-700 mt-1 line-clamp-2">
                                {{ Str::limit($ticket->description, 140) }}
                            </p>
                        </div>
                    </div>

                    <div class="flex-shrink-0">
                        <a href="{{ route('technician.tickets.show', $ticket->id) }}"
                           class="text-base font-medium text-red-600 hover:text-red-700 hover:underline">
                            Open →
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white border border-gray-100 rounded-xl p-6 text-center">
                <p class="text-base text-gray-500">No tickets found.</p>
            </div>
        @endforelse
    </div>

    <div>
        {{ $tickets->withQueryString()->links() }}
    </div>
</div>
@endsection
