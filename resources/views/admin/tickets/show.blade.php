@extends('layouts.app')

@section('title', 'Ticket Detail')

@section('content')
<div class="px-6 py-6 space-y-6">
    {{-- Breadcrumb --}}
    <div class="text-sm text-gray-500">
        <a href="{{ route('admin.tickets.index') }}" class="hover:underline text-red-600">Tickets</a>
        <span class="mx-1">/</span>
        <span>Detail</span>
    </div>

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Ticket Detail</h1>
            <p class="text-base text-gray-500">
                #{{ $ticket->ticket_number }} • {{ $ticket->created_at->format('d M Y, H:i') }}
            </p>
        </div>
        <a href="{{ route('admin.tickets.index') }}" class="text-base text-red-600 hover:underline">← Back to list</a>
    </div>

    @php
        $statusClass = match(strtolower($ticket->status)) {
            'new'      => 'bg-gray-100 text-gray-700',
            'on_going' => 'bg-blue-100 text-blue-700',
            'resolved' => 'bg-green-100 text-green-700',
            default    => 'bg-gray-100 text-gray-700'
        };
        $priorityDot = match(strtolower($ticket->priority)) {
            'high'   => 'bg-blue-500',
            'medium' => 'bg-yellow-400',
            'low'    => 'bg-green-500',
            default  => 'bg-gray-400'
        };
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left: Info --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Info card --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                <div class="flex flex-wrap items-center gap-2 mb-4">
                    <span class="w-2.5 h-2.5 rounded-full {{ $priorityDot }}"></span>
                    <span class="text-xs px-2 py-0.5 rounded-full {{ $statusClass }}">
                        {{ ucfirst(str_replace('_',' ', $ticket->status)) }}
                    </span>
                    <span class="text-xs bg-purple-100 text-purple-700 px-2 py-0.5 rounded-full">
                        {{ $ticket->category->full_name ?? $ticket->category->name ?? '-' }}
                    </span>
                    @if($ticket->assignee)
                        <span class="text-xs bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded-md">
                            {{ $ticket->assignee->name }}
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-[15px] leading-6">
                    <div class="space-y-4">
                        <div>
                            <p class="text-gray-500">Judul</p>
                            <p class="font-semibold text-gray-900 text-lg">{{ $ticket->title }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Pelapor</p>
                            <p class="font-medium">{{ $ticket->user->name ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Lokasi</p>
                            <p class="font-medium">{{ $ticket->location ?: '-' }}</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <p class="text-gray-500">Prioritas</p>
                            <div class="inline-flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full {{ $priorityDot }}"></span>
                                <span class="font-medium capitalize">{{ $ticket->priority }}</span>
                            </div>
                        </div>
                        <div>
                            <p class="text-gray-500">Teknisi</p>
                            @if($ticket->assignee)
                                <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 px-2 py-1 rounded-md text-sm">
                                    {{ $ticket->assignee->name }}
                                </span>
                            @else
                                <span class="italic text-gray-400 text-sm">Waiting for assignment</span>
                            @endif
                        </div>
                        <div>
                            <p class="text-gray-500">Status</p>
                            <span class="inline-flex text-xs px-2 py-0.5 rounded-full {{ $statusClass }}">
                                {{ ucfirst(str_replace('_',' ', $ticket->status)) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-5">
                    <p class="text-gray-500 text-base mb-1">Deskripsi</p>
                    <p class="text-[15px] text-gray-800 whitespace-pre-line leading-relaxed">
                        {{ $ticket->description }}
                    </p>
                </div>
            </div>

            {{-- Attachments --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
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
                        <ul class="mt-3 space-y-2 text-[15px]">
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
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-lg font-semibold text-gray-900">Log Aktivitas</h2>
                    @if (session('success'))
                        <span class="text-sm text-emerald-600">{{ session('success') }}</span>
                    @endif
                </div>

                @if($ticket->logs->count())
                    <div class="space-y-4">
                        @foreach($ticket->logs as $log)
                            <div class="flex items-start gap-3">
                                <div class="mt-1 w-2 h-2 rounded-full bg-gray-300"></div>
                                <div class="flex-1">
                                    <div class="text-[15px] text-gray-700">
                                        <span class="font-medium">{{ $log->user->name ?? 'System' }}</span>
                                        <span class="mx-1 text-gray-400">•</span>
                                        <span class="capitalize">{{ str_replace('_', ' ', $log->status) }}</span>
                                    </div>
                                    <div class="text-[15px] text-gray-800 whitespace-pre-line">{{ $log->note }}</div>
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

        {{-- Right: Admin Actions --}}
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Admin Actions</h3>

                <form method="POST" action="{{ route('admin.tickets.update', $ticket->id) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    {{-- Status --}}
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Status</label>
                        <select name="status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300">
                            @foreach(['new' => 'New','on_going' => 'On-Going','resolved' => 'Resolved'] as $value => $label)
                                <option value="{{ $value }}" @selected($ticket->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Priority --}}
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Priority</label>
                        <select name="priority" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300">
                            @foreach(['low' => 'Low','medium' => 'Medium','high' => 'High'] as $value => $label)
                                <option value="{{ $value }}" @selected($ticket->priority === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Assignee --}}
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Assign Technician</label>
                        <select name="assignee_id" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300">
                            <option value="">— Unassigned —</option>
                            @foreach($technicians as $tech)
                                <option value="{{ $tech->id }}" @selected($ticket->assignee_id === $tech->id)>
                                    {{ $tech->name }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-gray-400 mt-1">Tip: tampilkan hanya teknisi yang menangani kategori ini.</p>
                    </div>

                    {{-- Note --}}
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Note (optional)</label>
                        <textarea name="note" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300" placeholder="Tambahkan catatan perubahan..."></textarea>
                    </div>

                    <button type="submit" class="w-full bg-gray-900 hover:bg-black text-white py-2.5 rounded-lg text-base font-medium">
                        Save Changes
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
