@extends('layouts.app')

@section('content')
<div class="p-6 space-y-8 max-w-5xl mx-auto">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-gray-900">Ticket Detail</h1>
            <p class="text-sm text-gray-500 mt-1">Informasi lengkap tiket & penugasan teknisi</p>
        </div>
        <a href="{{ route('agent.tickets.index') }}" class="text-sm text-red-600 hover:underline">← Back to list</a>
    </div>

    @php
        $statusClass = $ticket->status === 'resolved' ? 'bg-emerald-100 text-emerald-700'
            : ($ticket->status === 'on_going' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700');
        $eff = strtolower($ticket->effective_priority ?? '');
        $priorityDot = match($eff) {
            'high'   => 'bg-red-500',
            'medium' => 'bg-yellow-400',
            'low'    => 'bg-green-500',
            default  => 'bg-gray-400'
        };
    @endphp

    {{-- Informasi + SLA --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <div class="lg:col-span-2 space-y-6">
        <div class="bg-white border rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Informasi</h2>

            <div class="flex items-center gap-2 mb-4">
                <span class="w-2.5 h-2.5 rounded-full {{ $priorityDot }}"></span>
                <span class="inline-block px-2 py-1 rounded-full text-xs font-medium {{ $statusClass }}">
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

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                <div>
                    <p class="text-gray-500">No Tiket</p>
                    <p class="font-medium text-gray-900">{{ $ticket->ticket_number }}</p>
                </div>

                <div>
                    <p class="text-gray-500">Prioritas</p>
                    <span class="inline-flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full {{ $priorityDot }}"></span>
                        <span class="font-medium text-gray-900 capitalize">{{ $ticket->effective_priority ?? '—' }}</span>
                    </span>
                    @if(optional($ticket->category->priority)->name)
                        <p class="text-[11px] text-gray-500 mt-1">
                            (Kategori: {{ $ticket->category->name }} • Priority: {{ $ticket->category->priority->name }})
                        </p>
                    @endif
                </div>

                <div>
                    <p class="text-gray-500">Kategori</p>
                    <p class="font-medium text-gray-900">
                        {{ $ticket->category->full_name ?? $ticket->category->name ?? '-' }}
                    </p>
                </div>

                <div class="md:col-span-2">
                    <p class="text-gray-500">Deskripsi</p>
                    <p class="font-medium text-gray-800 whitespace-pre-line">{{ $ticket->description }}</p>
                </div>
            </div>
        </div>

        {{-- Log Aktivitas --}}
        <div class="bg-white border rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Log Aktivitas</h2>

            @if ($ticket->logs->isEmpty())
                <p class="text-sm text-gray-500 italic">Belum ada aktivitas.</p>
            @else
                <ul class="space-y-4">
                    @foreach ($ticket->logs as $log)
                        <li class="flex items-start gap-3 text-sm">
                            <span class="mt-2 w-2 h-2 rounded-full bg-gray-300"></span>
                            <div>
                                <p class="text-gray-800">
                                    <span class="font-medium">{{ $log->user->name ?? 'System' }}</span>
                                    <span class="mx-1 text-gray-400">•</span>
                                    <span class="capitalize">{{ str_replace('_',' ', $log->status) }}</span>
                                </p>
                                @if($log->note)
                                    <p class="text-gray-600 mt-0.5 whitespace-pre-line">{{ $log->note }}</p>
                                @endif
                                <p class="text-xs text-gray-400 mt-1">{{ $log->created_at->format('d M Y, H:i') }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Attachments --}}
        <div class="bg-white border rounded-xl shadow-sm p-6">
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
                    <ul class="mt-3 space-y-2 text-sm">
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
                <p class="text-sm text-gray-500">Tidak ada lampiran.</p>
            @endif
        </div>
      </div>

      {{-- Right: SLA + Assignee --}}
      <div class="space-y-6">
        {{-- SLA (hanya saat NEW) --}}
        <div class="bg-white border rounded-xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">SLA Response</h3>
            @if($ticket->response_deadline && $ticket->status === 'new')
                <p class="text-sm text-gray-500">
                    Batas respon: <span class="font-medium text-gray-700">{{ $ticket->response_deadline->format('d M Y, H:i') }}</span>
                </p>
                <div class="mt-2">
                    <div id="slaCountdown"
                         class="inline-flex items-center text-xl font-bold px-3 py-1.5 rounded-md"
                         data-deadline="{{ $ticket->response_deadline->timestamp * 1000 }}"
                         data-start="{{ $ticket->created_at->timestamp * 1000 }}">
                        --
                    </div>
                    <p id="slaState" class="text-sm mt-1 text-gray-500">Counting…</p>
                </div>
            @else
                <p class="text-sm text-gray-500">SLA response tidak berjalan (tiket sudah diproses/selesai atau tidak terdefinisi).</p>
            @endif
        </div>

        {{-- Assignee --}}
        <div class="bg-white border rounded-xl shadow-sm p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Assignee</h2>

            @if ($ticket->assignee)
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-sm font-bold">
                        {{ strtoupper(substr($ticket->assignee->name,0,1)) }}
                    </div>
                    <div class="text-sm">
                        <span class="font-medium text-gray-900">{{ $ticket->assignee->name }}</span>
                        <span class="mx-1 text-gray-400">•</span>
                        <span class="text-gray-500">Teknisi</span>
                    </div>
                </div>
                <button onclick="document.getElementById('assignModal').showModal()"
                        class="mt-4 border border-gray-200 hover:bg-gray-50 text-sm px-4 py-2 rounded-lg">
                    Ubah Penugasan
                </button>
            @else
                <p class="text-sm text-red-600 font-medium mb-3">Belum ada teknisi assigned</p>
                <button onclick="document.getElementById('assignModal').showModal()"
                        class="bg-red-600 hover:bg-red-700 text-white text-sm px-4 py-2 rounded-lg">
                    Manual Assign
                </button>
            @endif
        </div>
      </div>
    </div>

    {{-- Modal Manual Assign --}}
    <dialog id="assignModal"
            class="rounded-xl p-0 w-full max-w-3xl backdrop:bg-black/50
                   md:top-1/2 md:left-1/2 md:-translate-x-1/2 md:-translate-y-1/2 md:fixed">
        <form method="POST" action="{{ route('agent.tickets.assign', $ticket->id) }}"
              class="bg-white rounded-xl p-6 space-y-5 shadow-xl">
            @csrf

            <div class="flex items-start justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Manual Assign</h3>
                    <p class="text-sm text-gray-500">Tiket <span class="font-medium text-red-600">#{{ $ticket->ticket_number }}</span></p>
                    <p class="mt-1 text-xs text-gray-500">Pilih satu teknisi dengan checkbox. Klik lagi untuk batal (unassign).</p>
                </div>
                <button type="button" class="px-3 py-1.5 text-sm rounded-lg hover:bg-gray-100"
                        onclick="document.getElementById('assignModal').close()">✕</button>
            </div>

            {{-- Toolbar --}}
            <div class="flex items-center gap-2">
                <div class="relative w-full md:w-1/2">
                    <input id="techSearch" type="text" placeholder="Cari teknisi atau kategori…"
                           class="w-full border rounded-lg pl-9 pr-3 py-2 text-sm">
                    <svg class="w-4 h-4 absolute left-3 top-2.5 text-gray-400" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M10 2a8 8 0 105.293 14.293l4.707 4.707 1.414-1.414-4.707-4.707A8 8 0 0010 2zm0 2a6 6 0 110 12A6 6 0 0110 4z"/>
                    </svg>
                </div>
                <button type="button" id="clearSelectionBtn"
                        class="border border-gray-200 text-gray-700 hover:bg-gray-50 text-sm px-3 py-2 rounded-lg">
                    Clear Selection
                </button>
            </div>

            <input type="hidden" name="assignee_id" id="assigneeId" value="">

            <div class="overflow-x-auto border rounded-lg">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="text-left px-3 py-2 w-8">Pilih</th>
                            <th class="text-left px-3 py-2">Technician</th>
                            <th class="text-left px-3 py-2">Kategori</th>
                            <th class="text-left px-3 py-2">Availability</th>
                        </tr>
                    </thead>
                    <tbody id="techTableBody" class="divide-y divide-gray-100">
                        @foreach ($technicians as $tech)
                            @php
                                $avail = strtolower($tech->available_in ?? '');
                                $pill  = str_contains($avail,'now') ? 'bg-emerald-100 text-emerald-700' :
                                         (str_contains($avail,'jam') || str_contains($avail,'hour') ? 'bg-amber-100 text-amber-700' :
                                         'bg-slate-100 text-slate-700');
                            @endphp
                            <tr class="hover:bg-gray-50 tech-row">
                                <td class="px-3 py-2 align-top">
                                    <input type="checkbox" class="assigneeBox h-4 w-4" data-id="{{ $tech->id }}">
                                </td>
                                <td class="px-3 py-2 align-top">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-full bg-gray-100 text-gray-700 flex items-center justify-center text-xs font-bold">
                                            {{ strtoupper(substr($tech->name,0,1)) }}
                                        </div>
                                        <div>
                                            <div class="font-medium text-gray-900 tech-name">{{ $tech->name }}</div>
                                            <div class="text-xs text-gray-500">ID: {{ $tech->id }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2 align-top">
                                    @php $cats = $tech->categories ?? $tech->handledCategories ?? collect(); @endphp
                                    <div class="flex flex-wrap gap-1 tech-cats">
                                        @forelse($cats as $c)
                                            <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-700 text-xs">{{ $c->name }}</span>
                                        @empty
                                            <span class="text-xs text-gray-400">-</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-3 py-2 align-top">
                                    <span class="px-2 py-0.5 rounded-full text-xs {{ $pill }}">
                                        {{ $tech->available_in ?? 'Unknown' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between text-xs text-gray-500">
                <div>Tips: Centang satu teknisi untuk assign. Hapus centang untuk unassign.</div>
                <div id="selectedTechLabel" class="font-medium text-gray-700 hidden">
                    Terpilih: <span id="selectedTechName"></span>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm">
                    Simpan
                </button>
                <button type="button" onclick="document.getElementById('assignModal').close()"
                        class="px-4 py-2 rounded-lg text-sm text-gray-600 hover:bg-gray-100">
                    Tutup
                </button>
            </div>
        </form>
    </dialog>
</div>

{{-- Single-select checkbox + bisa uncheck + filter --}}
<script>
(function(){
  const boxes   = Array.from(document.querySelectorAll('.assigneeBox'));
  const hidden  = document.getElementById('assigneeId');
  const clearBtn= document.getElementById('clearSelectionBtn');
  const labelWrap = document.getElementById('selectedTechLabel');
  const labelName = document.getElementById('selectedTechName');
  let lastBox = null;

  function updateHidden(target){
    if (target && target.checked){
      hidden.value = target.dataset.id;
      lastBox = target;
      const row = target.closest('tr');
      const name = row?.querySelector('.tech-name')?.textContent?.trim() || '';
      labelName.textContent = name;
      labelWrap.classList.remove('hidden');
    } else {
      hidden.value = '';
      lastBox = null;
      labelWrap.classList.add('hidden');
      labelName.textContent = '';
    }
  }

  boxes.forEach(box => {
    box.addEventListener('change', (e) => {
      if (e.target.checked){
        boxes.forEach(b => { if(b !== e.target) b.checked = false; });
        updateHidden(e.target);
      } else {
        if (lastBox === e.target){ updateHidden(null); }
      }
    });
  });

  clearBtn?.addEventListener('click', () => {
    boxes.forEach(b => b.checked = false);
    updateHidden(null);
  });

  const searchInput = document.getElementById('techSearch');
  const rows = Array.from(document.querySelectorAll('#techTableBody .tech-row'));
  searchInput?.addEventListener('input', () => {
    const q = (searchInput.value || '').toLowerCase();
    rows.forEach(r => {
      const name = r.querySelector('.tech-name')?.textContent.toLowerCase() || '';
      const cats = r.querySelector('.tech-cats')?.textContent.toLowerCase() || '';
      r.style.display = (name.includes(q) || cats.includes(q)) ? '' : 'none';
    });
  });
})();
</script>

{{-- Countdown JS (aktif hanya saat NEW) --}}
@if($ticket->response_deadline && $ticket->status === 'new')
@push('scripts')
<script>
(function(){
  const wrap  = document.getElementById('slaCountdown');
  if(!wrap) return;
  const label = document.getElementById('slaState');
  const dlMs  = Number(wrap.getAttribute('data-deadline'));
  const stMs  = Number(wrap.getAttribute('data-start'));
  const fmt = (ms)=>{
    const s = Math.max(0, Math.floor(ms/1000));
    const d = Math.floor(s/86400);
    const h = Math.floor((s%86400)/3600);
    const m = Math.floor((s%3600)/60);
    const sec = s%60;
    if(d>0) return `${d}d ${h}h ${m}m ${sec}s`;
    if(h>0) return `${h}h ${m}m ${sec}s`;
    return `${m}m ${sec}s`;
  };
  const tick = ()=>{
    const now  = Date.now();
    const diff = dlMs - now;
    if(diff <= 0){
      wrap.textContent = 'OVERDUE';
      wrap.className = 'inline-flex items-center text-xl font-bold px-3 py-1.5 rounded-md bg-red-100 text-red-700';
      if(label) label.textContent = 'Lewat batas respons.';
      return;
    }
    const total = dlMs - stMs;
    const pct   = diff / total;
    wrap.textContent = fmt(diff);
    wrap.className = 'inline-flex items-center text-xl font-bold px-3 py-1.5 rounded-md ' +
      (pct >= 0.5 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700');
    if(label) label.textContent = (pct >= 0.5) ? 'Masih dalam batas aman.' : 'Segera respon agar tidak overdue.';
    requestAnimationFrame(()=>setTimeout(tick, 1000));
  };
  tick();
})();
</script>
@endpush
@endif
@endsection
