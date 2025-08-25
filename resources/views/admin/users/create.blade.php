<div class="w-full lg:w-1/3">
  <div class="bg-white border border-gray-100 rounded-xl shadow-sm p-5">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">Create User</h2>

    <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-4" id="userCreateForm">
      @csrf

      {{-- Name --}}
      <div>
        <label class="block text-sm text-gray-600 mb-1">Name</label>
        <input type="text" name="name" value="{{ old('name') }}"
               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300"
               required>
        @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
      </div>

      {{-- Email --}}
      <div>
        <label class="block text-sm text-gray-600 mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email') }}"
               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300"
               required>
        @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
      </div>

      {{-- Password --}}
      <div>
        <label class="block text-sm text-gray-600 mb-1">Password</label>
        <input type="password" name="password"
               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300"
               required>
        @error('password') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
      </div>

      {{-- Role --}}
      <div>
        <label class="block text-sm text-gray-600 mb-1">Role</label>
        <select name="role" id="createRoleSelect"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300"
                required>
          <option value="user"           @selected(old('role')==='user')>User</option>
          <option value="helpdesk_agent" @selected(old('role')==='helpdesk_agent')>Helpdesk Agent</option>
          <option value="it_support"     @selected(old('role')==='it_support')>Technician</option>
          <option value="admin"          @selected(old('role')==='admin')>Admin</option>
        </select>
        @error('role') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
      </div>

      {{-- Categories (parent only) --}}
      <div id="createCategoryBox" class="space-y-2 hidden">
        <label class="block text-sm text-gray-600">Categories (Parent)</label>

        <div class="border border-gray-200 rounded-lg p-2 bg-white max-h-64 overflow-y-auto space-y-1">
          @foreach(($parentCategories ?? collect()) as $cat)
            <label class="flex items-center gap-2 text-sm">
              <input type="checkbox" name="categories[]"
                     value="{{ $cat->id }}"
                     class="h-4 w-4"
                     @checked(collect(old('categories', []))->contains($cat->id))>
              <span class="uppercase">{{ $cat->name }}</span>
            </label>
          @endforeach

          @if(($parentCategories ?? collect())->isEmpty())
            <p class="text-sm text-gray-400">Belum ada parent category.</p>
          @endif
        </div>

        <p class="text-xs text-gray-500">Khusus <b>Technician / IT Support</b>, pilih kategori induk yang ditangani.</p>
        @error('categories') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        @error('categories.*') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
      </div>

      <div class="pt-2 text-right">
        <button type="submit"
                class="inline-flex items-center justify-center bg-gray-900 hover:bg-black text-white px-5 py-2 rounded-lg text-base font-medium">
          Create
        </button>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script>
(function(){
  const roleSelect  = document.getElementById('createRoleSelect');
  const catBox      = document.getElementById('createCategoryBox');

  function isTech(v){ v=(v||'').toLowerCase(); return v==='it_support' || v==='technician'; }
  function sync(){
    const show = isTech(roleSelect.value);
    catBox.classList.toggle('hidden', !show);
    if(!show){
      document.querySelectorAll('#createCategoryBox input[name="categories[]"]').forEach(el => el.checked = false);
    }
  }
  roleSelect?.addEventListener('change', sync);
  sync();
})();
</script>
@endpush
