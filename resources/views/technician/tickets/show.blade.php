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
                        'new'       => 'bg-amber-100 text-amber-700',
                        'on_going'  => 'bg-blue-100 text-blue-700',
                        'resolved'  => 'bg-green-100 text-green-700',
                        'cancelled' => 'bg-red-100 text-red-700',
                        default     => 'bg-gray-100 text-gray-700'
                    };

                    // priority efektif: low / medium / high (diambil dari Category->Priority)
                    $eff = strtolower($ticket->effective_priority ?? '');
                    $prioDot = match($eff) {
                        'high'   => 'bg-red-500',
                        'medium' => 'bg-yellow-400',
                        'low'    => 'bg-green-500',
                        default  => 'bg-gray-400'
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
                                <span class="font-medium capitalize">
                                  {{ $ticket->effective_priority ?? '—' }}
                                </span>
                            </div>
                            @if(optional($ticket->category->priority)->name)
                                <p class="text-xs text-gray-500 mt-1">
                                    (Kategori: {{ $ticket->category->name }} • Priority: {{ $ticket->category->priority->name }})
                                </p>
                            @endif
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
                                         onerror="this.classList.add('hidden');this.nextElementSibling.classList.remove('hidden');">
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

        {{-- Right: Actions + SLA countdown --}}
        <div class="space-y-6">
        {{-- SLA Box --}}
        <div class="bg-white border border-gray-100 rounded-xl p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">SLA Response</h3>

            @if($ticket->status === 'new' && $ticket->response_deadline)
                <p class="text-sm text-gray-500">
                    Batas respon: <span class="font-medium text-gray-700">{{ $ticket->response_deadline->format('d M Y, H:i') }}</span>
                </p>
                <div class="mt-2">
                    <div id="slaCountdown"
                        class="inline-flex items-center text-xl font-bold px-3 py-1.5 rounded-md"
                        data-deadline="{{ $ticket->response_deadline->timestamp * 1000 }}">
                        --
                    </div>
                    <p id="slaState" class="text-sm mt-1 text-gray-500">Counting…</p>
                </div>
            @elseif($ticket->status !== 'new')
                <p class="text-sm text-gray-500">Tiket sudah dikonfirmasi, SLA countdown dihentikan.</p>
            @else
                <p class="text-sm text-gray-500">Tidak ada SLA terdefinisi untuk kategori ini.</p>
            @endif
        </div>

        {{-- Actions --}}
        <div class="bg-white border border-gray-100 rounded-xl p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-3">Technician Actions</h3>

            {{-- Konfirmasi Tiket (NEW -> ON GOING) --}}
            @if($ticket->status === 'new' && $ticket->assignee_id === auth()->id())
                <form method="POST" action="{{ route('technician.tickets.confirm', $ticket->id) }}" class="mb-4">
                    @csrf
                    <button type="submit"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded-lg text-base font-medium">
                        Konfirmasi Tiket (Mulai Proses)
                    </button>
                </form>
            @endif

            {{-- Update status (hanya kalau sudah dikonfirmasi / bukan new) --}}
            @if($ticket->status !== 'new')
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
                        <label class="block text-sm text-gray-600 mb-1">Catatan (opsional)</label>
                        <textarea name="note" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300" placeholder="Tambahkan catatan perubahan..."></textarea>
                    </div>

                    <button type="submit" class="w-full bg-gray-900 hover:bg-black text-white py-2 rounded-lg text-base font-medium">
                        Update Ticket
                    </button>
                </form>
            @endif
        </div>

        </div>
    </div>
</div>

@if($ticket->status === 'new' && $ticket->response_deadline)
@push('scripts')
<script>
(function(){
  const wrap   = document.getElementById('slaCountdown');
  if(!wrap) return;
  const label  = document.getElementById('slaState');
  const dlMs   = Number(wrap.getAttribute('data-deadline'));

  const fmt = (ms) => {
    const s = Math.max(0, Math.floor(ms / 1000));
    const d = Math.floor(s / 86400);
    const h = Math.floor((s % 86400) / 3600);
    const m = Math.floor((s % 3600) / 60);
    const sec = s % 60;
    if (d > 0) return `${d}d ${h}h ${m}m ${sec}s`;
    if (h > 0) return `${h}h ${m}m ${sec}s`;
    return `${m}m ${sec}s`;
  };

  const tick = () => {
    const now = Date.now();
    const diff = dlMs - now;
    if (diff <= 0) {
      wrap.textContent = 'OVERDUE';
      wrap.className = 'inline-flex items-center text-xl font-bold px-3 py-1.5 rounded-md bg-red-100 text-red-700';
      if (label) label.textContent = 'Lewat batas respons.';
      return;
    }

    const total = dlMs - {{ $ticket->created_at->timestamp * 1000 }};
    const pct   = diff / total;
    wrap.textContent = fmt(diff);

    wrap.className = 'inline-flex items-center text-xl font-bold px-3 py-1.5 rounded-md';
    if (pct >= 0.5) {
      wrap.classList.add('bg-emerald-100','text-emerald-700');
      if (label) label.textContent = 'Masih dalam batas aman.';
    } else {
      wrap.classList.add('bg-amber-100','text-amber-700');
      if (label) label.textContent = 'Segera respon agar tidak overdue.';
    }
    requestAnimationFrame(()=>setTimeout(tick, 1000));
  };
  tick();
})();
</script>
@endpush
@endif

@endsection
