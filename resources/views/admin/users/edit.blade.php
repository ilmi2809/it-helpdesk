@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto p-6">
  <div class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Edit User</h1>
        <p class="text-sm text-gray-500">{{ $user->name }} • {{ $user->email }}</p>
      </div>
      <a href="{{ route('admin.users.index') }}" class="text-red-600 hover:underline text-sm">← Back to list</a>
    </div>

    <form method="POST" action="{{ route('admin.users.update', $user->id) }}" id="editUserForm" class="space-y-4">
      @csrf
      @method('PUT')

      {{-- Name --}}
      <div>
        <label class="block text-sm text-gray-600 mb-1">Name</label>
        <input type="text" name="name" value="{{ old('name', $user->name) }}"
               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300">
        @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
      </div>

      {{-- Email --}}
      <div>
        <label class="block text-sm text-gray-600 mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email', $user->email) }}"
               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300">
        @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
      </div>

      {{-- Role --}}
      <div>
        <label class="block text-sm text-gray-600 mb-1">Role</label>
        @php $role = old('role', $user->role); @endphp
        <select name="role" id="editRoleSelect"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300">
          <option value="admin"          @selected($role==='admin')>Admin</option>
          <option value="helpdesk_agent" @selected($role==='helpdesk_agent')>Helpdesk Agent</option>
          <option value="it_support"     @selected($role==='it_support')>IT Support</option>
          <option value="user"           @selected($role==='user')>User</option>
        </select>
        @error('role') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
      </div>

      {{-- Categories (parent only, for IT Support) --}}
      <div id="editCategorySection" class="{{ $role==='it_support' ? '' : 'hidden' }}">
        <label class="block text-sm text-gray-600 mb-2">Categories (Parent)</label>
        <div class="border border-gray-200 rounded-lg p-3 bg-white max-h-64 overflow-y-auto space-y-2">
          @foreach($categories as $cat)
            @php $checked = in_array($cat->id, old('categories', $selectedCategoryIds ?? [])); @endphp
            <label class="flex items-center gap-2 text-sm">
              <input type="checkbox" name="categories[]" value="{{ $cat->id }}" class="h-4 w-4" {{ $checked ? 'checked' : '' }}>
              <span class="uppercase">{{ $cat->name }}</span>
            </label>
          @endforeach
        </div>
        @error('categories')   <p class="text-sm text-red-600 mt-2">{{ $message }}</p> @enderror
        @error('categories.*') <p class="text-sm text-red-600 mt-2">{{ $message }}</p> @enderror
      </div>

      <div class="pt-2">
        <button class="inline-flex items-center bg-gray-900 hover:bg-black text-white px-5 py-2 rounded-lg text-base font-medium">
          Update
        </button>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script>
(function(){
  const roleSelect = document.getElementById('editRoleSelect');
  const catBox     = document.getElementById('editCategorySection');
  function sync(){ catBox.classList.toggle('hidden', roleSelect.value !== 'it_support'); }
  roleSelect?.addEventListener('change', sync);
  sync();
})();
</script>
@endpush
@endsection
