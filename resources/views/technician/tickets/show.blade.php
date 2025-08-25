@extends('layouts.app')

@section('content')
<div class="p-6 space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Ticket Detail</h1>
            <p class="text-base text-gray-500">#{{ $ticket->ticket_number }} • {{ $ticket->created_at->format('d M Y, H:i') }}</p>
        </div>
        <a href="{{ route('technician.tickets.index') }}" class="text-base text-red-600 hover:underline">← Back to list</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left: Ticket info --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Info card --}}
            <div class="bg-white border border-gray-100 rounded-xl p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Informasi Tiket</h2>

                @php
                    $statusBadge = match(strtolower($ticket->status)) {
                        'new' => 'bg-gray-100 text-gray-700',
                        'on_going' => 'bg-blue-100 text-blue-700',
                        'resolved' => 'bg-green-100 text-green-700',
                        default => 'bg-gray-100 text-gray-700'
                    };
                    $prioDot = match(strtolower($ticket->priority)) {
                        'high' => 'bg-blue-500',
                        'medium' => 'bg-yellow-400',
                        'low' => 'bg-green-500',
                        default => 'bg-gray-400'
                    };
                @endphp

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-base">
                    <div class="space-y-4">
                        <div>
                            <p class="text-gray-500">Status</p>
                            <span class="inline-flex text-sm px-2 py-0.5 rounded-full {{ $statusBadge }}">
                                {{ ucfirst(str_replace('_',' ', $ticket->status)) }}
                            </span>
                        </div>

                        <div>
                            <p class="text-gray-500">Prioritas</p>
                            <div class="inline-flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full {{ $prioDot }}"></span>
                                <span class="font-medium capitalize">{{ $ticket->priority }}</span>
                            </div>
                        </div>

                        <div>
                            <p class="text-gray-500">Kategori</p>
                            <span class="inline-flex text-sm px-2 py-0.5 rounded-full bg-purple-100 text-purple-700">
                                {{ $ticket->category->full_name ?? $ticket->category->name ?? '-' }}
                            </span>
                        </div>

                        <div>
                            <p class="text-gray-500">Lokasi</p>
                            <p class="font-medium">{{ $ticket->location ?: '-' }}</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <p class="text-gray-500">Pelapor</p>
                            <p class="font-medium">{{ $ticket->user->name ?? '-' }}</p>
                        </div>

                        <div>
                            <p class="text-gray-500">Teknisi</p>
                            @if($ticket->assignee)
                                <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 px-2 py-1 rounded-md text-sm">
                                    👨‍💻 {{ $ticket->assignee->name }}
                                </span>
                            @else
                                <span class="italic text-gray-400 text-sm">Waiting for assignment</span>
                            @endif
                        </div>

                        <div>
                            <p class="text-gray-500">Judul</p>
                            <p class="font-semibold text-lg text-gray-900">{{ $ticket->title }}</p>
                        </div>
                    </div>
                </div>

                <div class="mt-5">
                    <p class="text-gray-500 text-base mb-1">Deskripsi</p>
                    <p class="text-base text-gray-800 whitespace-pre-line leading-relaxed">{{ $ticket->description }}</p>
                </div>
            </div>

            {{-- Attachments --}}
            <div class="bg-white border border-gray-100 rounded-xl p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-3">Lampiran</h2>

                @if($ticket->attachments->count())
                    @php
                        $imgs = $ticket->attachments->filter->is_image;
                        $others = $ticket->attachments->reject->is_image;
                    @endphp

                    @if($imgs->count())
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                            @foreach($imgs as $att)
                                <figure class="rounded-lg overflow-hidden border border-gray-100 bg-gray-50">
                                    <img src="{{ $att->public_url }}"
                                        alt="{{ basename($att->file_path) }}"
                                        class="w-full h-40 object-cover"
                                        loading="lazy"
                                        onerror="
                                        this.classList.add('hidden');
                                        this.nextElementSibling.classList.remove('hidden');
                                        ">
                                    <div class="hidden p-3 text-center text-xs text-gray-500">Preview gagal</div>
                                    <figcaption class="px-2 py-1 text-[11px] text-gray-600 truncate">
                                        {{ basename($att->file_path) }}
                                    </figcaption>
                                </figure>
                            @endforeach
                        </div>
                    @endif

                    @if($others->count())
                        <ul class="mt-3 space-y-2 text-base">
                            @foreach($others as $att)
                                <li class="flex items-center justify-between gap-3 rounded-lg border border-gray-100 px-3 py-2">
                                    <span class="truncate">{{ basename($att->file_path) }}</span>
                                    <a href="{{ $att->public_url }}" download
                                    class="shrink-0 rounded-md border border-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">
                                        Unduh
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    <p class="text-base text-gray-500">Tidak ada lampiran.</p>
                @endif
            </div>



            {{-- Logs --}}
            <div class="bg-white border border-gray-100 rounded-xl p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-3">Log Aktivitas</h2>
                @if($ticket->logs->count())
                    <div class="space-y-4">
                        @foreach($ticket->logs as $log)
                            <div class="flex items-start gap-3">
                                <div class="mt-1 w-2 h-2 rounded-full bg-gray-300"></div>
                                <div class="flex-1">
                                    <div class="text-base text-gray-700">
                                        <span class="font-medium">{{ $log->user->name ?? 'System' }}</span>
                                        <span class="mx-1 text-gray-400">•</span>
                                        <span class="capitalize">{{ str_replace('_', ' ', $log->status) }}</span>
                                    </div>
                                    <div class="text-base text-gray-800 whitespace-pre-line">{{ $log->note }}</div>
                                    <div class="text-sm text-gray-400 mt-1">{{ $log->created_at->format('d M Y, H:i') }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-base text-gray-500">Belum ada aktivitas.</p>
                @endif
            </div>
        </div>

        {{-- Right: Actions --}}
        <div class="space-y-6">
            <div class="bg-white border border-gray-100 rounded-xl p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-3">Technician Actions</h3>

                <form method="POST" action="{{ route('technician.tickets.update', $ticket->id) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Status</label>
                        <select name="status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300">
                            <option value="on_going"  @selected($ticket->status === 'on_going')>On-Going</option>
                            <option value="resolved"  @selected($ticket->status === 'resolved')>Resolved</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Priority</label>
                        <select name="priority" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300">
                            <option value="low"    @selected($ticket->priority === 'low')>Low</option>
                            <option value="medium" @selected($ticket->priority === 'medium')>Medium</option>
                            <option value="high"   @selected($ticket->priority === 'high')>High</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full bg-gray-900 hover:bg-black text-white py-2 rounded-lg text-base font-medium">
                        Update Ticket
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
