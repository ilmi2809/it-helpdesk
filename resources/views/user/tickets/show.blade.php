@extends('layouts.app')

@section('title', 'Ticket Detail')

@section('content')
<div class="px-6 py-6">
    {{-- Breadcrumb --}}
    <div class="text-sm text-gray-500 mb-4">
        <a href="{{ route('user.tickets.index') }}" class="hover:underline text-red-600">Ticket</a>
        <span class="mx-1">/</span>
        <span>Detail Tiket</span>
    </div>

    <h1 class="text-2xl font-semibold text-gray-800 mb-2">Detail Tiket</h1>
    <p class="text-sm text-gray-500 mb-6">Informasi lengkap mengenai tiket yang Anda laporkan.</p>

    {{-- Kartu Informasi Utama --}}
    @php
        $statusClass = match(strtolower($ticket->status)) {
            'new' => 'bg-gray-100 text-gray-700',
            'on_going' => 'bg-blue-100 text-blue-700',
            'resolved' => 'bg-green-100 text-green-700',
            default => 'bg-gray-100 text-gray-700'
        };

        $priorityClass = match(strtolower($ticket->priority)) {
            'high' => 'bg-blue-500',
            'medium' => 'bg-yellow-400',
            'low' => 'bg-green-500',
            default => 'bg-gray-400'
        };
    @endphp

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
        <h2 class="text-base font-semibold text-gray-800 mb-4">Informasi Tiket</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
            <div class="space-y-2">
                <div>
                    <div class="text-gray-500">Nomor Tiket</div>
                    <div class="font-medium">{{ $ticket->ticket_number }}</div>
                </div>
                <div>
                    <div class="text-gray-500">Tanggal Dibuat</div>
                    <div class="font-medium">{{ $ticket->created_at->format('d M Y') }}</div>
                </div>
                <div>
                    <div class="text-gray-500">Kategori</div>
                    <div class="font-medium">{{ $ticket->category->name ?? '-' }}</div>
                </div>
                <div>
                    <div class="text-gray-500">Deskripsi</div>
                    <div class="font-medium whitespace-pre-line">{{ $ticket->description }}</div>
                </div>
            </div>

            <div class="space-y-2">
                <div>
                    <div class="text-gray-500">Status</div>
                    <div class="inline-flex items-center gap-2">
                        <span class="text-xs px-2 py-0.5 rounded-full {{ $statusClass }}">
                            {{ ucfirst(str_replace('_',' ', $ticket->status)) }}
                        </span>
                    </div>
                </div>
                <div>
                    <div class="text-gray-500">Prioritas</div>
                    <div class="inline-flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full {{ $priorityClass }}"></span>
                        <span class="font-medium capitalize">{{ $ticket->priority }}</span>
                    </div>
                </div>
                <div>
                    <div class="text-gray-500">Lokasi</div>
                    <div class="font-medium">{{ $ticket->location ?: '-' }}</div>
                </div>
                <div>
                    <div class="text-gray-500">Assigned Technician</div>
                    <div class="font-medium">
                        {{ optional($ticket->technician)->name ?? 'Waiting for assignment' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Lampiran --}}
    <div class="mt-6 bg-white rounded-xl border border-gray-100 shadow-sm p-6">
        <h2 class="text-base font-semibold text-gray-800 mb-3">Lampiran</h2>
        @if($ticket->attachments->count())
            <ul class="list-disc ml-5 text-sm">
                @foreach($ticket->attachments as $att)
                    <li class="mb-1">
                        <a class="text-red-600 hover:underline"
                           href="{{ Storage::url($att->file_path) }}"
                           target="_blank">
                            {{ basename($att->file_path) }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-sm text-gray-500">Tidak ada lampiran.</p>
        @endif
    </div>

    {{-- Log Aktivitas --}}
    <div class="mt-6 bg-white rounded-xl border border-gray-100 shadow-sm p-6">
        <h2 class="text-base font-semibold text-gray-800 mb-3">Log Aktivitas</h2>
        @if($ticket->logs->count())
            <div class="space-y-4">
                @foreach($ticket->logs as $log)
                    <div class="flex items-start gap-3">
                        <div class="mt-1 w-2 h-2 rounded-full bg-gray-300"></div>
                        <div class="flex-1">
                            <div class="text-sm text-gray-600">
                                <span class="font-medium">{{ $log->user->name ?? 'System' }}</span>
                                <span class="mx-1 text-gray-400">•</span>
                                <span class="capitalize">{{ str_replace('_',' ', $log->status) }}</span>
                            </div>
                            <div class="text-sm text-gray-800 whitespace-pre-line">{{ $log->note }}</div>
                            <div class="text-xs text-gray-400 mt-1">{{ $log->created_at->format('d M Y, H:i') }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-500">Belum ada aktivitas.</p>
        @endif
    </div>

    <div class="mt-6 flex items-center gap-3">
        <a href="{{ route('user.tickets.index') }}"
           class="px-4 py-2 text-sm border rounded-lg hover:bg-gray-50">
            ← Kembali
        </a>

        {{-- (Opsional) tombol unduh tiket jika kamu punya route export --}}
        @if (Route::has('user.tickets.export'))
            <a href="{{ route('user.tickets.export', $ticket->id) }}"
               class="px-4 py-2 text-sm bg-red-600 hover:bg-red-700 text-white rounded-lg">
                Unduh Tiket
            </a>
        @endif
    </div>
</div>
@endsection
