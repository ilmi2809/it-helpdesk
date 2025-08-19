<div class="w-full lg:w-1/3 bg-white p-6 rounded-xl shadow-md">
    <h2 class="text-xl font-semibold mb-4 text-gray-800">Create User</h2>

    <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-5">
        @csrf

        {{-- Name --}}
        <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
            @error('name')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>

        {{-- Email --}}
        <div class="mb-3">
            <label class="form-label">User Email</label>
            <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
            @error('email')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>

        {{-- Password --}}
        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
            @error('password')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>

        {{-- Role --}}
        <div class="mb-3">
            <label class="form-label">Role</label>
            <select name="role" id="roleSelect" class="form-select" required>
            <option value="user"            @selected(old('role')==='user')>User</option>
            <option value="helpdesk_agent"  @selected(old('role')==='helpdesk_agent')>Helpdesk Agent</option>
            <option value="it_support"      @selected(old('role')==='it_support')>Technician</option>
            <option value="admin"           @selected(old('role')==='admin')>Admin</option>
            </select>
            @error('role')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>

        {{-- Category (parent only, shown only for Technician/It_support) --}}
        <div id="categoryBox" class="mb-3" style="display:none">
            <label class="form-label">Category</label>

            <div class="border rounded p-2" style="max-height:260px; overflow:auto">
            @foreach(($parentCategories ?? collect()) as $cat)
                <div class="form-check">
                <input class="form-check-input" type="checkbox"
                        name="categories[]"
                        id="cat{{ $cat->id }}"
                        value="{{ $cat->id }}"
                        @checked(collect(old('categories', []))->contains($cat->id))>
                <label class="form-check-label" for="cat{{ $cat->id }}">{{ $cat->name }}</label>
                </div>
            @endforeach
            @if(($parentCategories ?? collect())->isEmpty())
                <div class="text-muted small">(Belum ada parent category)</div>
            @endif
            </div>
            <div class="form-text">
            * Khusus Technician / IT Support, pilih <b>kategori induk</b> yang ditangani.
            </div>
            @error('categories')<div class="text-danger small">{{ $message }}</div>@enderror
            @error('categories.*')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>


        {{-- Submit --}}
        <div class="pt-4 text-right">
            <button type="submit"
                    class="bg-red-600 hover:bg-red-700 text-white font-semibold px-6 py-2 rounded-md shadow">
                Submit
            </button>
        </div>
    </form>
</div>

{{-- Script untuk toggle category --}}
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
  const roleSelect  = document.getElementById('roleSelect');
  const categoryBox = document.getElementById('categoryBox');

  function isTech(role){
    const v = (role || '').toLowerCase();
    return v === 'it_support' || v === 'technician';
  }

  function syncVisibility(){
    const show = isTech(roleSelect.value);
    categoryBox.style.display = show ? '' : 'none';
    if(!show){
      document.querySelectorAll('input[name="categories[]"]').forEach(el => el.checked = false);
    }
  }

  roleSelect.addEventListener('change', syncVisibility);
  syncVisibility(); // initial
});
</script>
@endpush
