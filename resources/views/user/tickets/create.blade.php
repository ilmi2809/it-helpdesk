@extends('layouts.app')

@section('title', 'Create Ticket')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-4xl">
    {{-- Notifikasi flash message --}}
    @if(session('success'))
        <div class="mb-4 bg-green-100 text-green-700 px-4 py-3 rounded">
            {{ session('success') }}
        </div>
    @endif

    <h1 class="text-2xl font-semibold mb-6">New Ticket</h1>

    <form action="{{ route('user.tickets.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">

        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 rounded p-3 mb-4">
                <strong>Form belum lengkap:</strong>
                <ul class="list-disc ml-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @csrf

        {{-- Subject --}}
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
            <input type="text" name="title" class="w-full border px-3 py-2 rounded" required placeholder="Ticket subject">
        </div>

        {{-- Category & Sub Category (Alpine.js, kirim ID numerik) --}}
        <div x-data="categoryPicker()" x-init="init('{{ route('user.categories.tree') }}')" class="space-y-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>

            <!-- Dropdown kategori -->
            <select name="category_id"
                    x-model="selectedCategoryId"
                    @change="updateSubCategories()"
                    class="w-full border px-3 py-2 rounded bg-white"
                    required>
                <option value="">Pilih Kategori</option>
                <template x-for="cat in nodes" :key="cat.id">
                    <option :value="cat.id" x-text="cat.text"></option>
                </template>
            </select>

            <!-- Dropdown sub kategori -->
            <select name="sub_category_id"
                    x-model="selectedSubCategoryId"
                    class="w-full border px-3 py-2 rounded bg-white"
                    required>
                <option value="">Pilih Sub Kategori</option>
                <template x-for="sub in subCategories" :key="sub.id">
                    <option :value="sub.id" x-text="sub.text"></option>
                </template>
            </select>
        </div>

        {{-- Priority --}}
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Priority</label>
            <select name="priority" class="w-full border px-3 py-2 rounded bg-white" required>
                <option value="">Select Priority</option>
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
            </select>
        </div>

        {{-- Description --}}
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Ticket Body</label>
            <textarea name="description" rows="5" class="w-full border px-3 py-2 rounded" required placeholder="Describe your issue..."></textarea>
        </div>

        {{-- Location (Dropdown Tree sesuai contoh + input Ruang) --}}
        <div x-data="{
            open: false,
            selected: '',
            room: '',
            expanded: {},
            toggle(key){ this.expanded[key] = !this.expanded[key]; },
            select(value){ this.selected = value; this.open = false; },
            fullLocation(){ return this.room ? `${this.selected} - ${this.room}` : this.selected; },
            displayText(){ return this.fullLocation() || 'Choose Location' }
        }" class="relative">
            <label class="block text-sm font-medium text-gray-700 mb-1">Location</label>

            <!-- Trigger Dropdown -->
            <div
                @click="open = !open"
                @keydown.escape.window="open = false"
                class="w-full border px-3 py-2 rounded cursor-pointer bg-white flex justify-between items-center"
                role="button" tabindex="0"
            >
                <span x-text="displayText()"></span>
                <svg class="w-4 h-4 ml-2" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 10.939l3.71-3.71a.75.75 0 011.08 1.04l-4.24 4.25a.75.75 0 01-1.08 0l-4.25-4.25a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </div>

            <!-- Hidden Input yang disubmit -->
            <input type="hidden" name="location" :value="fullLocation()">

            <!-- Dropdown Tree (mengikuti struktur yang kamu kirim) -->
            <div x-show="open" x-transition
                 @click.outside="open = false"
                 class="absolute z-50 bg-white w-full border mt-1 rounded shadow p-3 max-h-64 overflow-auto text-sm">
                <ul>
                    <li>
                        <div class="cursor-pointer font-semibold hover:bg-gray-100 px-2 py-1 rounded" @click.stop="toggle('head')">
                            Head Office
                        </div>
                        <ul x-show="expanded['head']" class="ml-4 mt-1">
                            <li @click.stop="select('Head Office - Rooftop')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Rooftop</li>
                            <li @click.stop="select('Head Office - Lantai 3')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Lantai 3</li>
                            <li @click.stop="select('Head Office - Lantai 2')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Lantai 2</li>
                            <li @click.stop="select('Head Office - Lantai M')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Lantai M</li>
                            <li @click.stop="select('Head Office - Lantai 1')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Lantai 1</li>
                            <li @click.stop="select('Head Office - Basement')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Basement</li>
                        </ul>
                    </li>

                    <li>
                        <div class="cursor-pointer font-semibold hover:bg-gray-100 px-2 py-1 rounded mt-2" @click.stop="toggle('halim')">
                            Halim Station
                        </div>
                        <ul x-show="expanded['halim']" class="ml-4 mt-1">
                            <li @click.stop="select('Halim Station - Lantai 2')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Lantai 2</li>
                            <li @click.stop="select('Halim Station - Lantai 1')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Lantai 1</li>
                        </ul>
                    </li>

                    <li>
                        <div class="cursor-pointer font-semibold hover:bg-gray-100 px-2 py-1 rounded mt-2" @click.stop="toggle('karawang')">
                            Karawang Station
                        </div>
                        <ul x-show="expanded['karawang']" class="ml-4 mt-1">
                            <li @click.stop="select('Karawang Station - Lantai 2')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Lantai 2</li>
                            <li @click.stop="select('Karawang Station - Lantai 1')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Lantai 1</li>
                        </ul>
                    </li>

                    <li>
                        <div class="cursor-pointer font-semibold hover:bg-gray-100 px-2 py-1 rounded mt-2" @click.stop="toggle('padalarang')">
                            Padalarang Station
                        </div>
                        <ul x-show="expanded['padalarang']" class="ml-4 mt-1">
                            <li @click.stop="select('Padalarang Station - Lantai 2')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Lantai 2</li>
                            <li @click.stop="select('Padalarang Station - Lantai 1')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Lantai 1</li>
                        </ul>
                    </li>

                    <li>
                        <div class="cursor-pointer font-semibold hover:bg-gray-100 px-2 py-1 rounded mt-2" @click.stop="toggle('tegalluar')">
                            Tegalluar Station
                        </div>
                        <ul x-show="expanded['tegalluar']" class="ml-4 mt-1">
                            <li @click.stop="select('Tegalluar Station - Lantai 2')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Lantai 2</li>
                            <li @click.stop="select('Tegalluar Station - Lantai 1')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">Lantai 1</li>
                        </ul>
                    </li>

                    <li>
                        <div class="cursor-pointer font-semibold hover:bg-gray-100 px-2 py-1 rounded mt-2" @click.stop="toggle('depo')">
                            Depo
                        </div>
                        <ul x-show="expanded['depo']" class="ml-4 mt-1">
                            <li @click.stop="select('Depo - OCC')" class="cursor-pointer hover:bg-gray-100 px-2 py-1 rounded">OCC</li>
                        </ul>
                    </li>
                </ul>
            </div>

            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Ruang</label>
                <input type="text" x-model="room" class="w-full border px-3 py-2 rounded" placeholder="Contoh: Comprehensive, R.305, Panel, dll">
            </div>
        </div>

        {{-- Attachment --}}
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Attachments (Optional)</label>
            <input type="file" name="attachment[]" multiple class="w-full border px-3 py-2 rounded bg-white" accept=".jpg,.jpeg,.png,.pdf">
            <p class="text-xs text-gray-400 mt-1">Supported formats: jpg, png, pdf. Max size: 10MB</p>
        </div>

        {{-- Submit --}}
        <div class="text-right">
            <button type="submit" class="bg-red-600 text-white px-6 py-2 rounded hover:bg-red-700">
                Send Ticket
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
/** CATEGORY PICKER (mengirim ID numerik untuk hindari error bigint) */
function categoryPicker(){
  return {
    nodes: [],
    selectedCategoryId: '',
    selectedSubCategoryId: '',
    subCategories: [],

    async init(url){
      const res = await fetch(url);
      const raw = await res.json();

      this.nodes = (raw || []).map(p => ({
        id: Number(p.id),          // Wajib numerik
        text: p.text,
        children: (p.children || []).map(c => ({
          id: Number(c.id),        // Wajib numerik
          text: c.text
        }))
      }));
    },

    updateSubCategories(){
      const catIdNum = Number(this.selectedCategoryId);
      const cat = this.nodes.find(c => c.id === catIdNum);
      this.subCategories = cat ? cat.children : [];
      this.selectedSubCategoryId = '';
    }
  }
}
</script>
@endpush

@endsection
