@extends('layouts.app')

@section('content')
<div class="p-6 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Manual Assign</h1>
        <p class="text-sm text-gray-500">Daftar tiket tanpa teknisi, segera lakukan penugasan.</p>
    </div>

    @if($tickets->isEmpty())
        <div class="p-5 border border-blue-200 bg-blue-50 text-blue-700 rounded-lg text-sm">
            ✅ Semua tiket sudah memiliki teknisi, tidak ada yang menunggu manual assign.
        </div>
    @else
        <div class="space-y-4">
            @foreach ($tickets as $ticket)
                <div class="bg-white border border-gray-100 rounded-xl p-4 flex justify-between items-center hover:shadow-md transition">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-gray-900">#{{ $ticket->ticket_number }}</span>
                            <span class="text-xs px-2 py-0.5 rounded-full 
                                {{ $ticket->priority === 'high' ? 'bg-red-100 text-red-600' :
                                   ($ticket->priority === 'medium' ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700') }}">
                                {{ ucfirst($ticket->priority) }} Priority
                            </span>
                        </div>
                        <h2 class="font-medium text-gray-800">{{ $ticket->title }}</h2>
                        <p class="text-xs text-gray-500">
                            Dibuat {{ $ticket->created_at->format('d M Y, H:i') }} 
                            oleh <span class="font-medium">{{ $ticket->user->name ?? '-' }}</span>
                        </p>
                    </div>

                    <a href="{{ route('agent.tickets.show', $ticket->id) }}#assignModal"
                       class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg shadow-sm">
                        Assign Now →
                    </a>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $tickets->links() }}
        </div>
    @endif
</div>
@endsection
