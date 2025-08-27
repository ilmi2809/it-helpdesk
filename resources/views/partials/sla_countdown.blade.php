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

  @push('scripts')
  <script>
  (function(){
    const wrap  = document.getElementById('slaCountdown');
    if(!wrap) return;
    const label = document.getElementById('slaState');
    const dlMs  = Number(wrap.getAttribute('data-deadline')); // UNIX ms
    const start = {{ $ticket->created_at->timestamp * 1000 }};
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
        wrap.classList.remove('bg-amber-100','text-amber-700','bg-emerald-100','text-emerald-700');
        wrap.classList.add('bg-red-100','text-red-700');
        if (label) label.textContent = 'Lewat batas respons.';
        return;
      }
      const total = dlMs - start;
      const pct   = diff / total;
      wrap.textContent = fmt(diff);

      wrap.classList.remove('bg-red-100','text-red-700','bg-emerald-100','text-emerald-700','bg-amber-100','text-amber-700');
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
@elseif($ticket->status !== 'new')
  <p class="text-sm text-gray-500">Tiket sudah dikonfirmasi/diproses, SLA countdown dihentikan.</p>
@else
  <p class="text-sm text-gray-500">Tidak ada SLA terdefinisi untuk kategori ini.</p>
@endif
