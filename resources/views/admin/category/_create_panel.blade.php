{{-- PANEL KANAN: Create Category & Sub-Category (match style) --}}
<div class="w-full lg:w-1/3">
  <div class="bg-white border border-gray-100 rounded-xl shadow-sm" x-data="{ tab: 'cat' }">
    {{-- Header --}}
    <div class="px-6 py-4 border-b">
      <h2 class="text-lg font-semibold text-gray-900">Create Category</h2>
      <p class="text-sm text-gray-500 mt-1">Tambah kategori induk atau sub-kategori baru.</p>
    </div>

    {{-- Body --}}
    <div class="px-6 py-5 space-y-5">
      {{-- Tabs (pill) --}}
      <div class="flex items-center gap-2">
        <button type="button"
                class="px-3 py-1.5 rounded-full border text-sm"
                :class="tab==='cat' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 hover:bg-gray-50'"
                @click="tab='cat'">
          Category
        </button>
        <button type="button"
                class="px-3 py-1.5 rounded-full border text-sm"
                :class="tab==='sub' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 hover:bg-gray-50'"
                @click="tab='sub'">
          Sub-Category
        </button>
      </div>

      {{-- Tab: Category (parent) --}}
      <div x-show="tab==='cat'" x-cloak>
        <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-4">
          @csrf
          <input type="hidden" name="parent_id" value="">
          
          <div>
            <label class="block text-sm text-gray-600 mb-1">New Category</label>
            <input name="name" placeholder="Type Category"
                   class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm
                          focus:ring-2 focus:ring-gray-100 focus:border-gray-300" required>
          </div>

          <div>
            <label class="block text-sm text-gray-600 mb-1">Description</label>
            <textarea name="description" rows="4" placeholder="Type Description"
                      class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm
                             focus:ring-2 focus:ring-gray-100 focus:border-gray-300"></textarea>
          </div>
          {{-- Small notes for UX --}}
          <div class="text-xs text-gray-500 pt-2">
            <p><b>Tips:</b> Gunakan nama singkat & jelas. Deskripsi membantu agent memilih kategori yang tepat.</p>
          </div>
          <div class="pt-3 border-t border-gray-100 text-right">
            <button class="inline-flex items-center justify-center bg-gray-900 hover:bg-black text-white
                           px-5 py-2.5 rounded-lg text-sm font-medium">
              Submit
            </button>
          </div>
        </form>
      </div>

      {{-- Tab: Sub-Category (child) --}}
      <div x-show="tab==='sub'" x-cloak>
        <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-4">
          @csrf

          <div>
            <label class="block text-sm text-gray-600 mb-1">Pilih Category</label>
            <select name="parent_id"
                    class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm
                           focus:ring-2 focus:ring-gray-100 focus:border-gray-300" required>
              <option value="">Pilih Category</option>
              @foreach($parentOptions as $p)
                <option value="{{ $p->id }}">{{ $p->name }}</option>
              @endforeach
            </select>
            <p class="text-xs text-gray-500 mt-1">Sub-category harus punya kategori induk.</p>
          </div>

          <div>
            <label class="block text-sm text-gray-600 mb-1">New Sub-Category</label>
            <input name="name" placeholder="Type Sub-Category"
                   class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm
                          focus:ring-2 focus:ring-gray-100 focus:border-gray-300" required>
          </div>

          <div>
            <label class="block text-sm text-gray-600 mb-1">Description</label>
            <textarea name="description" rows="4" placeholder="Type Description"
                      class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm
                             focus:ring-2 focus:ring-gray-100 focus:border-gray-300"></textarea>
          </div>

          <div class="pt-3 border-t border-gray-100 text-right">
            <button class="inline-flex items-center justify-center bg-gray-900 hover:bg-black text-white
                           px-5 py-2.5 rounded-lg text-sm font-medium">
              Submit
            </button>
          </div>
        </form>
      </div>

    </div>
  </div>
</div>
