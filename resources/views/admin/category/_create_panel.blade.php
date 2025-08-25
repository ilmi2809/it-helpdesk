<div class="w-full lg:w-1/3 bg-white border border-gray-100 rounded-xl shadow-sm p-5" x-data="{ tab: 'cat' }">
  <h2 class="text-lg font-semibold text-gray-900 mb-4">Create Category</h2>

  {{-- Tabs --}}
  <div class="flex items-center gap-2 mb-4">
    <button type="button"
            class="px-3 py-1.5 rounded-full border transition"
            :class="tab==='cat' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 hover:bg-gray-50'"
            @click="tab='cat'">Category</button>
    <button type="button"
            class="px-3 py-1.5 rounded-full border transition"
            :class="tab==='sub' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 hover:bg-gray-50'"
            @click="tab='sub'">Sub-Category</button>
  </div>

  {{-- Parent --}}
  <div x-show="tab==='cat'" x-cloak>
    <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-4">
      @csrf
      <input type="hidden" name="parent_id" value="">

      <div>
        <label class="block text-sm text-gray-600 mb-1">Category Name</label>
        <input name="name" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300" required>
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">Description</label>
        <textarea name="description" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300"></textarea>
      </div>

      <div class="text-right">
        <button class="inline-flex items-center bg-gray-900 hover:bg-black text-white px-5 py-2 rounded-lg text-base font-medium">
          Submit
        </button>
      </div>
    </form>
  </div>

  {{-- Child --}}
  <div x-show="tab==='sub'" x-cloak>
    <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-4">
      @csrf
      <div>
        <label class="block text-sm text-gray-600 mb-1">Parent Category</label>
        <select name="parent_id" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300" required>
          <option value="">Select parent…</option>
          @foreach($parentOptions as $p)
            <option value="{{ $p->id }}">{{ $p->name }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">Sub-Category Name</label>
        <input name="name" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300" required>
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">Description</label>
        <textarea name="description" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300"></textarea>
      </div>

      <div class="text-right">
        <button class="inline-flex items-center bg-gray-900 hover:bg-black text-white px-5 py-2 rounded-lg text-base font-medium">
          Submit
        </button>
      </div>
    </form>
  </div>
</div>
