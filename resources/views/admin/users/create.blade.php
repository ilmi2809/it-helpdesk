<div class="w-full lg:w-3/2">
  <div class="bg-white border border-gray-100 rounded-xl shadow-sm h-full">
    {{-- Header --}}
    <div class="px-6 py-4 border-b">
      <h2 class="text-lg font-semibold text-gray-900">Create User</h2>
      <p class="text-sm text-gray-500 mt-1">
        Tambahkan user baru ke sistem. Pastikan memilih <span class="font-medium text-gray-700">role</span> 
        dan <span class="font-medium text-gray-700">kategori</span> dengan benar.
      </p>
    </div>

    {{-- Body --}}
    <div class="px-6 py-6">
      <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-5">
        @csrf

        {{-- Name --}}
        <div>
          <label class="block text-sm text-gray-600 mb-1">Name</label>
          <input type="text" name="name"
                 class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-gray-100 focus:border-gray-300"
                 required>
        </div>

        {{-- Email --}}
        <div>
          <label class="block text-sm text-gray-600 mb-1">Email</label>
          <input type="email" name="email"
                 class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-gray-100 focus:border-gray-300"
                 required>
        </div>

        {{-- Password --}}
        <div>
          <label class="block text-sm text-gray-600 mb-1">Password</label>
          <input type="password" name="password"
                 class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-gray-100 focus:border-gray-300"
                 required>
          <p class="text-xs text-gray-500 mt-1">Gunakan password minimal 8 karakter.</p>
        </div>

        {{-- Role --}}
        <div>
          <label class="block text-sm text-gray-600 mb-1">Role</label>
          <select name="role" id="createRoleSelect"
                  class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-gray-100 focus:border-gray-300"
                  required>
            <option value="user">User</option>
            <option value="helpdesk_agent">Helpdesk Agent</option>
            <option value="it_support">Technician / IT Support</option>
            <option value="admin">Admin</option>
          </select>
          <p class="text-xs text-gray-500 mt-1">
            <b>Catatan:</b> Pilih <i>Technician / IT Support</i> jika user akan menangani kategori masalah tertentu.
          </p>
        </div>

        {{-- Categories --}}
        <div id="createCategoryBox" class="space-y-2 hidden">
          <label class="block text-sm text-gray-600">Categories (Parent)</label>
          <div class="border border-gray-200 rounded-lg p-2 bg-white max-h-64 overflow-y-auto space-y-1">
            @foreach(($parentCategories ?? collect()) as $cat)
              <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="categories[]" value="{{ $cat->id }}" class="h-4 w-4">
                <span class="uppercase text-[11px] tracking-wide text-gray-700">{{ $cat->name }}</span>
              </label>
            @endforeach
            @if(($parentCategories ?? collect())->isEmpty())
              <p class="text-sm text-gray-400">Belum ada parent category.</p>
            @endif
          </div>
          <p class="text-xs text-gray-500">Kategori hanya relevan untuk role <b>Technician / IT Support</b>.</p>
        </div>

        {{-- Footer --}}
        <div class="pt-3 border-t border-gray-100 text-right">
          <button type="submit"
                  class="inline-flex items-center justify-center bg-gray-900 hover:bg-black text-white px-6 py-2.5 rounded-lg text-sm font-medium">
            Create
          </button>
        </div>
      </form>
    </div>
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
