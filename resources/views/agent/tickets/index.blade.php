@extends('layouts.app')

@section('content')
<div class="p-6 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Tickets</h1>
        <p class="text-gray-500 text-sm">Kelola tiket berdasarkan status & prioritas</p>
    </div>

    {{-- Search & Filter --}}
    <form method="GET" class="flex flex-col md:flex-row md:items-center gap-3">
        <input type="text" name="search" value="{{ request('search') }}" 
               placeholder="Search ticket..." 
               class="w-full md:w-1/2 border rounded-lg px-3 py-2 text-sm">
        <select name="time" onchange="this.form.submit()" 
                class="border rounded-lg px-3 py-2 text-sm">
            <option value="">All Time</option>
            <option value="today" @selected(request('time')==='today')>Today</option>
            <option value="this_week" @selected(request('time')==='this_week')>This Week</option>
            <option value="this_month" @selected(request('time')==='this_month')>This Month</option>
        </select>
    </form>

    {{-- Tabs --}}
    @php
        $statusOptions = ['all' => 'All Tickets', 'new' => 'New', 'on_going' => 'On-Going', 'resolved' => 'Resolved'];
        $currentStatus = request('status', 'all');
    @endphp
    <div class="flex space-x-6 border-b mt-4">
        @foreach($statusOptions as $key => $label)
            <a href="{{ route('agent.tickets.index', ['status' => $key] + request()->except('page')) }}"
               class="py-2 text-sm font-medium border-b-2 {{ $currentStatus === $key ? 'border-red-500 text-red-600' : 'border-transparent text-gray-500 hover:text-red-600 hover:border-red-500' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Ticket List --}}
    <div class="space-y-4">
        @forelse ($tickets as $ticket)
            <div class="bg-white border rounded-xl p-4 shadow-sm hover:shadow-md transition">
                <div class="flex justify-between items-start">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium
                                {{ $ticket->status === 'new' ? 'bg-gray-100 text-gray-700' :
                                   ($ticket->status === 'on_going' ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700') }}">
                                {{ ucfirst(str_replace('_',' ', $ticket->status)) }}
                            </span>
                            <span class="text-sm font-semibold text-gray-900">#{{ $ticket->ticket_number }}</span>
                        </div>
                        <h2 class="text-gray-800 font-bold mt-1">{{ $ticket->title }}</h2>
                        <p class="text-sm text-gray-600">{{ Str::limit($ticket->description, 100) }}</p>
                        <p class="text-xs text-gray-400 mt-1">By {{ $ticket->user->name }} • {{ $ticket->created_at->format('d M Y H:i') }}</p>
                    </div>
                    <a href="{{ route('agent.tickets.show', $ticket->id) }}"
                       class="text-red-600 text-sm font-medium hover:underline">
                        Open →
                    </a>
                </div>
            </div>
        @empty
            <div class="text-center py-10 text-gray-500 text-sm">Tidak ada tiket ditemukan.</div>
        @endforelse
    </div>

    <div>
        {{ $tickets->links() }}
    </div>
</div>
@endsection
