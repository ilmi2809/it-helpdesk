@extends('layouts.app')

@section('title', 'Create Ticket')

@section('content')
<div class="mx-auto max-w-4xl px-6 py-8 space-y-8">
    {{-- Flash --}}
    @if(session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Heading --}}
    <header>
        <h1 class="text-2xl font-semibold text-gray-900">New Ticket</h1>
        <p class="text-sm text-gray-500">Isi detail tiket secara singkat dan jelas.</p>
    </header>

    {{-- Error summary --}}
    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-700">
            <p class="font-medium">Form belum lengkap:</p>
            <ul class="mt-1 list-disc pl-5 text-sm">
                @foreach ($errors->all() as $error)
                    <li class="leading-relaxed">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="ticketForm" action="{{ route('user.tickets.store') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
        @csrf

        {{-- Card: Basic Info --}}
        <section class="rounded-xl border border-gray-100 bg-white p-6">
            <h2 class="mb-4 text-base font-semibold text-gray-900">Informasi Dasar</h2>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                {{-- Subject --}}
                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm text-gray-700">Subject</label>
                    <input type="text" name="title" required
                           placeholder="Contoh: Internet putus di lantai 2"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-[15px] focus:border-red-300 focus:outline-none focus:ring-2 focus:ring-red-100">
                </div>

                {{-- Category (rapi) --}}
                <div class="md:col-span-2" x-data="catPicker()" x-init="init('{{ route('user.categories.tree') }}')">
                    <label class="block text-sm font-medium text-gray-700">Category</label>
                    <p class="mt-1 text-xs text-gray-500">Pilih kategori utama, lalu sub-category jika tersedia.</p>

                    <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
                        {{-- Parent --}}
                        <div>
                            <div class="mb-1 text-xs text-gray-500">Parent Category</div>
                            <select x-model="parentId" @change="onParentChange"
                                    :disabled="parents.length === 0"
                                    class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-[15px] focus:border-red-300 focus:ring-2 focus:ring-red-100 disabled:cursor-not-allowed disabled:bg-gray-50" required>
                                <option value="" x-show="parents.length > 0">Pilih Parent</option>
                                <option disabled x-show="parents.length === 0">Memuat kategori...</option>
                                <template x-for="p in parents" :key="p.id">
                                    <option :value="p.id" x-text="p.text"></option>
                                </template>
                            </select>
                        </div>

                        {{-- Sub --}}
                        <div>
                            <div class="mb-1 flex items-center justify-between">
                                <div class="text-xs text-gray-500">Sub-Category</div>
                                <div class="text-[11px] text-gray-400" x-show="children.length === 0 && parentId">Tidak ada sub-category</div>
                            </div>
                            <select x-model="childId" :disabled="children.length === 0"
                                    class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-[15px] focus:border-red-300 focus:ring-2 focus:ring-red-100 disabled:cursor-not-allowed disabled:bg-gray-50">
                                <option value="">Pilih Sub-Category</option>
                                <template x-for="c in children" :key="c.id">
                                    <option :value="c.id" x-text="c.text"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    {{-- Hidden yang dikirim ke server: leaf kalau ada, kalau tidak ya parent --}}
                    <input type="hidden" name="category_id" :value="resolvedCategoryId()">

                    @error('category_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    {{-- Priority (dipindah ke bawah Category) --}}
                    <div class="mt-5">
                        <label class="mb-1 block text-sm text-gray-700">Priority</label>
                        <select name="priority" required
                                class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-[15px] focus:border-red-300 focus:outline-none focus:ring-2 focus:ring-red-100">
                            <option value="">Select Priority</option>
                            <option value="low">Low — tidak mendesak</option>
                            <option value="medium">Medium — sedang</option>
                            <option value="high">High — mendesak</option>
                        </select>
                    </div>
                </div>
            </div>
        </section>

        {{-- Card: Lokasi & Deskripsi --}}
        <section class="rounded-xl border border-gray-100 bg-white p-6">
            <h2 class="mb-4 text-base font-semibold text-gray-900">Lokasi & Deskripsi</h2>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                {{-- Location dropdown tree + room --}}
                <div x-data="{
                        open:false, selected:'', room:'',
                        expanded:{}, 
                        toggle(k){ this.expanded[k]=!this.expanded[k]; },
                        select(v){ this.selected=v; this.open=false; },
                        full(){ return this.room ? `${this.selected} - ${this.room}` : this.selected; },
                        label(){ return this.full() || 'Choose Location' }
                    }" class="relative">
                    <label class="mb-1 block text-sm text-gray-700">Location</label>

                    <!-- Trigger -->
                    <div role="button" tabindex="0"
                        @click="open = !open" @keydown.escape.window="open=false"
                        class="flex w-full items-center justify-between rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-[15px] focus-within:border-red-300 focus-within:ring-2 focus-within:ring-red-100">
                        <span x-text="label()"></span>
                        <svg class="ml-2 h-4 w-4 text-gray-500" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 10.94l3.71-3.71a.75.75 0 111.08 1.04l-4.24 4.25a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                        </svg>
                    </div>

                    <!-- Hidden input -->
                    <input type="hidden" name="location" :value="full()">

                    <!-- Dropdown -->
                    <div x-show="open" x-transition
                        @click.outside="open=false"
                        class="absolute z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white p-3 text-sm shadow-sm">
                        <ul class="max-h-64 overflow-auto space-y-2 pr-1">
                            {{-- Head Office --}}
                            <li>
                                <button type="button" class="w-full rounded px-2 py-1 text-left font-semibold hover:bg-gray-50" 
                                        @click.stop="toggle('head')">Head Office</button>
                                <ul x-show="expanded['head']" class="ml-4 mt-1 space-y-1 border-l pl-2">
                                    <li><button type="button" @click.stop="select('Head Office - Rooftop')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Rooftop</button></li>
                                    <li><button type="button" @click.stop="select('Head Office - Lantai 3')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Lantai 3</button></li>
                                    <li><button type="button" @click.stop="select('Head Office - Lantai 2')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Lantai 2</button></li>
                                    <li><button type="button" @click.stop="select('Head Office - Lantai M')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Lantai M</button></li>
                                    <li><button type="button" @click.stop="select('Head Office - Lantai 1')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Lantai 1</button></li>
                                    <li><button type="button" @click.stop="select('Head Office - Basement')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Basement</button></li>
                                </ul>
                            </li>

                            {{-- Halim --}}
                            <li>
                                <button type="button" class="w-full rounded px-2 py-1 text-left font-semibold hover:bg-gray-50" 
                                        @click.stop="toggle('halim')">Halim Station</button>
                                <ul x-show="expanded['halim']" class="ml-4 mt-1 space-y-1 border-l pl-2">
                                    <li><button type="button" @click.stop="select('Halim Station - Lantai 2')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Lantai 2</button></li>
                                    <li><button type="button" @click.stop="select('Halim Station - Lantai 1')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Lantai 1</button></li>
                                </ul>
                            </li>

                            {{-- Karawang --}}
                            <li>
                                <button type="button" class="w-full rounded px-2 py-1 text-left font-semibold hover:bg-gray-50" 
                                        @click.stop="toggle('karawang')">Karawang Station</button>
                                <ul x-show="expanded['karawang']" class="ml-4 mt-1 space-y-1 border-l pl-2">
                                    <li><button type="button" @click.stop="select('Karawang Station - Lantai 2')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Lantai 2</button></li>
                                    <li><button type="button" @click.stop="select('Karawang Station - Lantai 1')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Lantai 1</button></li>
                                </ul>
                            </li>

                            {{-- Padalarang --}}
                            <li>
                                <button type="button" class="w-full rounded px-2 py-1 text-left font-semibold hover:bg-gray-50" 
                                        @click.stop="toggle('padalarang')">Padalarang Station</button>
                                <ul x-show="expanded['padalarang']" class="ml-4 mt-1 space-y-1 border-l pl-2">
                                    <li><button type="button" @click.stop="select('Padalarang Station - Lantai 2')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Lantai 2</button></li>
                                    <li><button type="button" @click.stop="select('Padalarang Station - Lantai 1')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Lantai 1</button></li>
                                </ul>
                            </li>

                            {{-- Tegalluar --}}
                            <li>
                                <button type="button" class="w-full rounded px-2 py-1 text-left font-semibold hover:bg-gray-50" 
                                        @click.stop="toggle('tegalluar')">Tegalluar Station</button>
                                <ul x-show="expanded['tegalluar']" class="ml-4 mt-1 space-y-1 border-l pl-2">
                                    <li><button type="button" @click.stop="select('Tegalluar Station - Lantai 2')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Lantai 2</button></li>
                                    <li><button type="button" @click.stop="select('Tegalluar Station - Lantai 1')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">Lantai 1</button></li>
                                </ul>
                            </li>

                            {{-- Depo --}}
                            <li>
                                <button type="button" class="w-full rounded px-2 py-1 text-left font-semibold hover:bg-gray-50" 
                                        @click.stop="toggle('depo')">Depo</button>
                                <ul x-show="expanded['depo']" class="ml-4 mt-1 space-y-1 border-l pl-2">
                                    <li><button type="button" @click.stop="select('Depo - OCC')" class="w-full rounded px-2 py-1 text-left hover:bg-gray-50">OCC</button></li>
                                </ul>
                            </li>
                        </ul>
                    </div>

                    <!-- Ruang -->
                    <div class="mt-4">
                        <label class="mb-1 block text-sm text-gray-700">Ruang</label>
                        <input type="text" x-model="room"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-[15px] focus:border-red-300 focus:outline-none focus:ring-2 focus:ring-red-100"
                            placeholder="Contoh: R.305, Panel, Comprehensive">
                    </div>
                </div>

                {{-- Description --}}
                <div class="md:col-span-1 md:row-span-2">
                    <label class="mb-1 block text-sm text-gray-700">Ticket Body</label>
                    <textarea name="description" rows="8" required
                              placeholder="Deskripsikan masalah yang terjadi, langkah yang sudah dicoba, dan dampaknya."
                              class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-[15px] leading-relaxed focus:border-red-300 focus:outline-none focus:ring-2 focus:ring-red-100"></textarea>
                </div>
            </div>
        </section>

        {{-- Card: Attachment --}}
        <section class="rounded-xl border border-gray-100 bg-white p-6">
            <h2 class="mb-4 text-base font-semibold text-gray-900">Lampiran</h2>
            <div>
                <label class="mb-1 block text-sm text-gray-700">Attachments (optional)</label>
                <input id="attachments" type="file" name="attachment[]" multiple
                       accept=".jpg,.jpeg,.png,.pdf"
                       class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-[15px] file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-1.5 file:text-sm file:text-gray-700 hover:file:bg-gray-200 focus:border-red-300 focus:outline-none focus:ring-2 focus:ring-red-100">
                <p class="mt-1 text-xs text-gray-500">Format: JPG, PNG, PDF • Maks. 10MB per file.</p>
            </div>
        </section>

        {{-- Actions --}}
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('user.tickets.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Cancel</a>
            <button type="submit" class="rounded-lg bg-red-600 px-5 py-2 text-sm font-medium text-white hover:bg-red-700">Send Ticket</button>
        </div>
    </form>
</div>

{{-- Modal oversize file --}}
<dialog id="oversizeDialog" class="w-full max-w-md rounded-2xl p-0">
    <div class="rounded-2xl border border-gray-100 bg-white p-5">
        <div class="mb-3 flex items-start justify-between">
            <h3 class="text-base font-semibold text-gray-900">File terlalu besar</h3>
            <button type="button" class="rounded-md px-2 py-1 text-sm text-gray-600 hover:bg-gray-100" onclick="oversizeDialog.close()">Close</button>
        </div>
        <p class="text-sm text-gray-600">Beberapa file melebihi batas <span class="font-medium">10MB</span> per file. Silakan hapus atau kompres terlebih dahulu:</p>
        <ul id="oversizeList" class="mt-2 list-disc pl-5 text-sm text-gray-700"></ul>
        <div class="mt-4 text-right">
            <button type="button" class="rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50" onclick="oversizeDialog.close()">OK</button>
        </div>
    </div>
</dialog>

@push('scripts')
<script>
/** CATEGORY PICKER (mengirim ID numerik untuk hindari error bigint) */
function catPicker(){
  return {
    parents: [],
    children: [],
    parentId: '',
    childId: '',
    async init(url){
      try{
        const res = await fetch(url);
        const raw = await res.json();
        this.parents = (raw || []).map(p => ({
          id: Number(p.id),
          text: p.text,
          children: (p.children || []).map(c => ({ id: Number(c.id), text: c.text }))
        }));
      }catch(e){ console.error('Category tree error:', e); }
    },
    onParentChange(){
      const p = this.parents.find(x => x.id === Number(this.parentId));
      this.children = p ? p.children : [];
      this.childId  = '';
    },
    resolvedCategoryId(){
      // kirim ID sub jika ada; kalau parent tidak punya child, kirim ID parent
      if (this.children.length > 0) {
        return this.childId || '';
      }
      return this.parentId || '';
    }
  }
}

/** Attachment size guard (10MB/file) + modal warning */
(function(){
  const MAX_MB = 10;
  const form = document.getElementById('ticketForm');
  const input = document.getElementById('attachments');
  const dlg = document.getElementById('oversizeDialog');
  const list = document.getElementById('oversizeList');

  function bytesToMB(b){ return (b / (1024*1024)).toFixed(2); }

  function findOversize(files){
    const bad = [];
    for (const f of files){
      if (f.size > MAX_MB * 1024 * 1024){
        bad.push(`${f.name} — ${bytesToMB(f.size)} MB`);
      }
    }
    return bad;
  }

  function showDialog(items){
    list.innerHTML = '';
    items.forEach(t => {
      const li = document.createElement('li');
      li.textContent = t;
      list.appendChild(li);
    });
    if (!dlg.open) dlg.showModal();
  }

  input?.addEventListener('change', () => {
    const bad = findOversize(input.files || []);
    if (bad.length) {
      input.value = '';
      showDialog(bad);
    }
  });

  form?.addEventListener('submit', (e) => {
    const bad = findOversize(input?.files || []);
    if (bad.length){
      e.preventDefault();
      showDialog(bad);
    }
  });
})();
</script>
@endpush
@endsection
