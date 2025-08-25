@extends('layouts.app')

@section('content')
<div class="p-6 space-y-8">

    {{-- Header --}}
    <div>
        <h1 class="text-3xl font-bold text-gray-900">Helpdesk Agent Dashboard</h1>
        <p class="text-base text-gray-500">Ringkasan status tiket & aktivitas terbaru</p>
    </div>

    {{-- Summary Cards (compact, clean, low shadow) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Tiket Baru --}}
        <div class="bg-white border border-gray-100 rounded-lg shadow-sm p-4">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-red-100 text-red-600">
                        {{-- icon inbox --}}
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M19 3H5a2 2 0 0 0-2 2v9h5l2 3h6l2-3h5V5a2 2 0 0 0-2-2zM5 5h14v7h-3.382a2 2 0 0 0-1.79 1.106L13 15h-2l-.828-1.894A2 2 0 0 0 8.382 12H5V5z"/>
                        </svg>
                    </span>
                    <span class="text-sm font-medium text-gray-600">Tiket Baru</span>
                </div>
                @php $gNew = 0; @endphp
            </div>
            <div class="mt-1 text-3xl font-extrabold text-gray-900 leading-tight">{{ $newCount }}</div>
            @if(isset($gNew))
                <div class="mt-2 text-xs font-medium text-gray-500">Perubahan: <span class="text-gray-600">{{ $gNew }}%</span></div>
            @endif
        </div>

        {{-- Dalam Proses --}}
        <div class="bg-white border border-gray-100 rounded-lg shadow-sm p-4">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-amber-100 text-amber-600">
                        {{-- icon spinner --}}
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2a1 1 0 0 1 1 1v3a1 1 0 1 1-2 0V3a1 1 0 0 1 1-1zm7.071 3.929a1 1 0 0 1 0 1.414l-2.121 2.12a1 1 0 0 1-1.415-1.414l2.122-2.12a1 1 0 0 1 1.414 0zM21 11a1 1 0 1 1 0 2h-3a1 1 0 1 1 0-2h3zM7.465 7.05a1 1 0 0 1-1.414 1.414L3.93 6.343A1 1 0 1 1 5.343 4.93l2.122 2.12zM4 11a1 1 0 1 1 0 2H1a1 1 0 1 1 0-2h3zm2.05 7.465a1 1 0 0 1 1.414 0l2.121 2.122a1 1 0 0 1-1.414 1.414L6.05 19.88a1 1 0 0 1 0-1.415zM13 21a1 1 0 1 1-2 0v-3a1 1 0 1 1 2 0v3zm7.071-3.929a1 1 0 0 1-1.414 0l-2.12-2.121a1 1 0 0 1 1.414-1.415l2.12 2.122a1 1 0 0 1 0 1.414z"/>
                        </svg>
                    </span>
                    <span class="text-sm font-medium text-gray-600">Dalam Proses</span>
                </div>
            </div>
            <div class="mt-1 text-3xl font-extrabold text-gray-900 leading-tight">{{ $onGoingCount }}</div>
        </div>

        {{-- Selesai --}}
        <div class="bg-white border border-gray-100 rounded-lg shadow-sm p-4">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-emerald-100 text-emerald-600">
                        {{-- icon check --}}
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M20.285 6.708a1 1 0 0 1 .007 1.414l-9.19 9.285a1 1 0 0 1-1.424-.016L3.7 10.7a1 1 0 1 1 1.414-1.414l5.2 5.2 8.483-8.483a1 1 0 0 1 1.487.006z"/>
                        </svg>
                    </span>
                    <span class="text-sm font-medium text-gray-600">Tiket Selesai</span>
                </div>
            </div>
            <div class="mt-1 text-3xl font-extrabold text-gray-900 leading-tight">{{ $resolvedCount }}</div>
        </div>

        {{-- Total --}}
        <div class="bg-white border border-gray-100 rounded-lg shadow-sm p-4">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-slate-100 text-slate-600">
                        {{-- icon list --}}
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M4 6h16v2H4V6zm0 5h16v2H4v-2zm0 5h10v2H4v-2z"/>
                        </svg>
                    </span>
                    <span class="text-sm font-medium text-gray-600">Total Tiket</span>
                </div>
            </div>
            <div class="mt-1 text-3xl font-extrabold text-gray-900 leading-tight">{{ $totalCount }}</div>
        </div>
    </div>

    {{-- Tiket Terbaru --}}
    <div class="bg-white border border-gray-100 rounded-xl shadow-sm">
        <div class="flex items-center justify-between px-5 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-900">Tiket Terbaru</h2>
            {{-- optional filter/search bisa ditaruh di sini --}}
        </div>

        @php
            $statusPill = function($status){
                $s = strtolower($status);
                return match($s){
                    'new'       => 'bg-gray-100 text-gray-700',
                    'on_going'  => 'bg-blue-100 text-blue-700',
                    'resolved'  => 'bg-emerald-100 text-emerald-700',
                    default     => 'bg-gray-100 text-gray-700',
                };
            };
            $priorityDot = function($p){
                $p = strtolower($p);
                return match($p){
                    'high'   => 'bg-blue-500',
                    'medium' => 'bg-amber-400',
                    'low'    => 'bg-emerald-500',
                    default  => 'bg-gray-400',
                };
            };
        @endphp

        <div class="divide-y divide-gray-100">
            @forelse ($latestTickets as $ticket)
                <div class="px-5 py-4 flex items-start justify-between hover:bg-gray-50/60">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full {{ $priorityDot($ticket->priority) }}"></span>
                            <p class="text-sm font-semibold text-gray-900 truncate">
                                {{ $ticket->ticket_number }} — {{ $ticket->title }}
                            </p>
                        </div>
                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                            <span class="px-2 py-0.5 rounded-full {{ $statusPill($ticket->status) }}">
                                {{ ucfirst(str_replace('_',' ',$ticket->status)) }}
                            </span>
                            <span class="text-gray-400">•</span>
                            <span class="text-gray-500">{{ $ticket->created_at->format('d M Y, H:i') }}</span>
                            @if($ticket->category)
                                <span class="text-gray-400">•</span>
                                <span class="text-gray-600">Kategori: <span class="font-medium">{{ $ticket->category->name }}</span></span>
                            @endif
                            @if($ticket->assignee)
                                <span class="text-gray-400">•</span>
                                <span class="text-gray-600">Teknisi: <span class="font-medium">{{ $ticket->assignee->name }}</span></span>
                            @endif
                        </div>
                    </div>
                    <div class="shrink-0">
                        <a href="{{ route('agent.tickets.show', $ticket->id) }}"
                           class="inline-flex items-center px-3 py-1.5 text-sm border rounded-lg hover:bg-gray-50 text-red-600 border-red-200">
                            Lihat
                        </a>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-gray-500">
                    Belum ada tiket.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
