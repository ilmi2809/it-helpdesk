@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto">
  <h1 class="text-2xl font-semibold mb-6">Edit User</h1>

  <form method="POST" action="{{ route('admin.users.update', $user->id) }}" id="editUserForm">
    @csrf
    @method('PUT')

    {{-- Name --}}
    <div class="mb-4">
      <label class="block text-sm font-medium mb-1">Name</label>
      <input type="text" name="name" value="{{ old('name', $user->name) }}" class="w-full border rounded-lg px-3 py-2">
      @error('name') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>

    {{-- Email --}}
    <div class="mb-4">
      <label class="block text-sm font-medium mb-1">Email</label>
      <input type="email" name="email" value="{{ old('email', $user->email) }}" class="w-full border rounded-lg px-3 py-2">
      @error('email') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>

    {{-- Role --}}
    <div class="mb-4">
      <label class="block text-sm font-medium mb-1">Role</label>
      <select name="role" id="roleSelect" class="w-full border rounded-lg px-3 py-2">
        @php $role = old('role', $user->role); @endphp
        <option value="admin" {{ $role==='admin' ? 'selected' : '' }}>Admin</option>
        <option value="helpdesk_agent" {{ $role==='helpdesk_agent' ? 'selected' : '' }}>Helpdesk Agent</option>
        <option value="it_support" {{ $role==='it_support' ? 'selected' : '' }}>IT Support</option>
        <option value="user" {{ $role==='user' ? 'selected' : '' }}>User</option>
      </select>
      @error('role') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>

    {{-- Categories (hanya untuk IT Support) --}}
    <div class="mb-4 {{ old('role', $user->role)==='it_support' ? '' : 'hidden' }}" id="categorySection">
        <label class="block text-sm font-medium mb-2">Category</label>

        <div class="border rounded-lg p-3 max-h-64 overflow-y-auto space-y-2 bg-white">
          @foreach($categories as $cat)
            @php $checked = in_array($cat->id, old('categories', $selectedCategoryIds ?? [])); @endphp
            <label class="flex items-center gap-2">
              <input type="checkbox" name="categories[]" value="{{ $cat->id }}" class="h-4 w-4"
                     {{ $checked ? 'checked' : '' }}>
              <span class="text-sm uppercase">{{ $cat->name }}</span>
            </label>
          @endforeach
        </div>

        @error('categories')   <p class="text-red-600 text-sm mt-2">{{ $message }}</p> @enderror
        @error('categories.*') <p class="text-red-600 text-sm mt-2">{{ $message }}</p> @enderror
    </div>

    <button class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Update</button>
  </form>
</div>

{{-- Toggle tampil/hidden kategori berdasar role --}}
<script>
    const roleSelect = document.getElementById('roleSelect');
    const categorySection = document.getElementById('categorySection');
    function toggleCategory(){
      categorySection.classList.toggle('hidden', roleSelect.value !== 'it_support');
    }
    roleSelect?.addEventListener('change', toggleCategory);
    toggleCategory();
</script>
@endsection
