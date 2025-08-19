{{-- PANEL KANAN: Create Category & Sub-Category --}}
<div class="w-full lg:w-1/3 bg-white p-6 rounded shadow" x-data="{ tab: 'cat' }">
    <h2 class="text-lg font-semibold mb-4">Create Category</h2>

    {{-- Tabs --}}
    <div class="flex items-center gap-2 mb-4">
      <button type="button"
        class="px-3 py-1 rounded-full border"
        :class="tab==='cat' ? 'bg-red-500 text-white border-red-500' : 'bg-white text-gray-700'"
        @click="tab='cat'">Category</button>
      <button type="button"
        class="px-3 py-1 rounded-full border"
        :class="tab==='sub' ? 'bg-red-500 text-white border-red-500' : 'bg-white text-gray-700'"
        @click="tab='sub'">Sub‑Category</button>
    </div>

    {{-- Tab: Category (parent) --}}
    <div x-show="tab==='cat'">
      <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-3">
        @csrf
        {{-- parent_id dibiarkan kosong/NULL untuk parent --}}
        <input type="hidden" name="parent_id" value="">

        <div>
          <label class="block text-sm text-gray-700 mb-1">New Category</label>
          <input name="name" class="w-full border rounded px-3 py-2" placeholder="Type Category" required>
        </div>

        <div>
          <label class="block text-sm text-gray-700 mb-1">Description</label>
          <textarea name="description" rows="4" class="w-full border rounded px-3 py-2" placeholder="Type Description"></textarea>
        </div>

        <div class="text-right">
          <button class="bg-red-600 hover:bg-red-700 text-white px-5 py-2 rounded">Submit</button>
        </div>
      </form>
    </div>

    {{-- Tab: Sub-Category (child) --}}
    <div x-show="tab==='sub'">
      <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-3">
        @csrf

        <div>
          <label class="block text-sm text-gray-700 mb-1">Pilih Category</label>
          <select name="parent_id" class="w-full border rounded px-3 py-2" required>
            <option value="">Pilih Category</option>
            @foreach($parentOptions as $p)
              <option value="{{ $p->id }}">{{ $p->name }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="block text-sm text-gray-700 mb-1">New Sub‑Category</label>
          <input name="name" class="w-full border rounded px-3 py-2" placeholder="Type Sub‑Category" required>
        </div>

        <div>
          <label class="block text-sm text-gray-700 mb-1">Description</label>
          <textarea name="description" rows="4" class="w-full border rounded px-3 py-2" placeholder="Type Description"></textarea>
        </div>

        <div class="text-right">
          <button class="bg-red-600 hover:bg-red-700 text-white px-5 py-2 rounded">Submit</button>
        </div>
      </form>
    </div>
</div>
