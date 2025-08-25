@extends('layouts.app')

@section('title', 'My Tickets')

@section('content')
<div class="px-6 py-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <h1 class="text-2xl font-semibold text-gray-800">My Tickets</h1>
        <a href="{{ route('user.tickets.create') }}"
           class="inline-flex items-center justify-center bg-red-600 hover:bg-red-700 text-white text-sm px-4 py-2 rounded-lg shadow-sm transition">
            + New Ticket
        </a>
    </div>

    {{-- Ticket List --}}
    <div class="space-y-4">
        @forelse ($tickets as $ticket)
            @php
                $priorityColor = match(strtolower($ticket->priority)) {
                    'high'   => 'bg-red-500',
                    'medium' => 'bg-yellow-400',
                    'low'    => 'bg-green-500',
                    default  => 'bg-gray-400'
                };

                $statusColor = match(strtolower($ticket->status)) {
                    'new'       => 'bg-amber-100 text-amber-700',   // highlight kuning
                    'on_going'  => 'bg-blue-100 text-blue-700',
                    'resolved'  => 'bg-green-100 text-green-700',
                    'cancelled' => 'bg-red-100 text-red-700',
                    default     => 'bg-gray-100 text-gray-700'
                };

                // badge kategori
                $categoryName = optional($ticket->category)->full_name ?? optional($ticket->category)->name ?? 'No Category';
            @endphp

            <div class="bg-white rounded-xl shadow-sm p-4 border border-gray-100 hover:shadow-md transition">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center flex-wrap gap-2">
                        <span class="w-2.5 h-2.5 rounded-full {{ $priorityColor }}"></span>

                        <p class="font-semibold text-gray-800 text-sm">
                            #{{ $ticket->ticket_number }}
                        </p>

                        <span class="text-xs text-gray-700 bg-gray-100 px-2 py-0.5 rounded-full font-medium">
                            {{ ucfirst($ticket->priority) }}
                        </span>

                        <span class="text-xs px-2 py-0.5 rounded-full font-medium {{ $statusColor }}">
                            {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                        </span>

                        {{-- Category badge --}}
                        <span class="text-xs bg-purple-100 text-purple-700 px-2 py-0.5 rounded-full font-medium">
                            {{ $categoryName }}
                        </span>
                    </div>

                    <p class="text-xs text-gray-500">{{ $ticket->created_at->format('d M Y, H:i') }}</p>
                </div>

                <div class="mt-2">
                    <h2 class="text-sm font-bold text-gray-900">{{ $ticket->title }}</h2>
                    <p class="text-sm text-gray-600 mt-1">{{ Str::limit($ticket->description, 120) }}</p>
                </div>

                {{-- Assigned Technician --}}
                <div class="mt-3 flex items-center justify-between">
                    <div class="text-xs text-gray-600">
                        @if($ticket->assignee)
                            <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 px-2 py-1 rounded-md">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 15c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                Assigned to: <span class="font-medium">{{ $ticket->assignee->name }}</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 bg-orange-50 text-orange-700 px-2 py-1 rounded-md">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Waiting for assignment
                            </span>
                        @endif
                    </div>

                    <a href="{{ route('user.tickets.show', $ticket->id) }}"
                       class="text-sm font-medium text-red-600 hover:text-red-700 hover:underline">
                        View →
                    </a>
                </div>
            </div>
        @empty
            <div class="text-center text-gray-500 text-sm py-10">
                You haven't created any tickets yet.
            </div>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $tickets->links() }}
    </div>
</div>
@endsection
