@extends('layouts.app')

@section('content')
<div class="p-6 space-y-6">
  {{-- Header --}}
  <div class="flex items-center justify-between">
    <div>
      <h1 class="text-3xl font-bold text-gray-900">Manage Users</h1>
      <p class="text-base text-gray-500">Create, edit, dan atur role & kategori teknisi/IT support</p>
    </div>
  </div>

  <div class="flex flex-col lg:flex-row gap-6">
    {{-- LEFT: Lists --}}
    <div class="w-full lg:w-2/3 space-y-6">

      {{-- TECHNICIAN & IT SUPPORT --}}
      <div class="bg-white border border-gray-100 rounded-xl shadow-sm">
        <div class="px-5 py-4 border-b">
          <h2 class="text-lg font-semibold text-gray-900">Technician & IT Support</h2>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-700 sticky top-0 z-10">
              <tr class="border-y border-gray-100">
                <th class="px-4 py-2 text-left w-12">No</th>
                <th class="px-4 py-2 text-left">Name</th>
                <th class="px-4 py-2 text-left">Email</th>
                <th class="px-4 py-2 text-left">Role</th>
                <th class="px-4 py-2 text-left">Categories</th>
                <th class="px-4 py-2 text-center w-40">Action</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
              @forelse ($technicians as $index => $user)
                <tr class="hover:bg-gray-50">
                  <td class="px-4 py-3 text-gray-500">{{ $index + 1 }}</td>
                  <td class="px-4 py-3 font-medium text-gray-900">{{ $user->name }}</td>
                  <td class="px-4 py-3 text-gray-700">{{ $user->email }}</td>
                  <td class="px-4 py-3 capitalize text-gray-700">{{ $user->role }}</td>
                  <td class="px-4 py-3">
                    @if($user->categories->isEmpty())
                      <span class="text-gray-400">—</span>
                    @else
                      <div class="max-h-14 overflow-y-auto pr-1 space-y-1">
                        @foreach($user->categories as $cat)
                          <span class="inline-block text-[11px] px-2 py-0.5 rounded-full bg-gray-100 text-gray-700"
                                title="{{ $cat->name }}">{{ Str::upper($cat->name) }}</span>
                        @endforeach
                      </div>
                    @endif
                  </td>
                  <td class="px-4 py-3">
                    <div class="flex items-center gap-2">
                      <a href="{{ route('admin.users.edit', $user) }}"
                         class="px-2.5 py-1 rounded border text-xs hover:bg-gray-50">Edit</a>
                      <button onclick="confirmDelete({{ $user->id }})"
                              class="px-2.5 py-1 rounded border text-xs hover:bg-gray-50 text-red-600">Delete</button>
                      <form id="delete-form-{{ $user->id }}" method="POST"
                            action="{{ route('admin.users.destroy', $user) }}" class="hidden">
                        @csrf @method('DELETE')
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="px-4 py-4 text-center text-gray-500">No technician/IT support users found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      {{-- OTHER USERS --}}
      <div class="bg-white border border-gray-100 rounded-xl shadow-sm">
        <div class="px-5 py-4 border-b">
          <h2 class="text-lg font-semibold text-gray-900">Other Users</h2>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-700 sticky top-0 z-10">
              <tr class="border-y border-gray-100">
                <th class="px-4 py-2 text-left w-12">No</th>
                <th class="px-4 py-2 text-left">Name</th>
                <th class="px-4 py-2 text-left">Email</th>
                <th class="px-4 py-2 text-left">Role</th>
                <th class="px-4 py-2 text-center w-40">Action</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
              @forelse ($otherUsers as $index => $user)
                <tr class="hover:bg-gray-50">
                  <td class="px-4 py-3 text-gray-500">{{ $index + 1 }}</td>
                  <td class="px-4 py-3 font-medium text-gray-900">{{ $user->name }}</td>
                  <td class="px-4 py-3 text-gray-700">{{ $user->email }}</td>
                  <td class="px-4 py-3 capitalize text-gray-700">{{ $user->role }}</td>
                  <td class="px-4 py-3">
                    <div class="flex items-center gap-2">
                      <a href="{{ route('admin.users.edit', $user) }}"
                         class="px-2.5 py-1 rounded border text-xs hover:bg-gray-50">Edit</a>
                      <button onclick="confirmDelete({{ $user->id }})"
                              class="px-2.5 py-1 rounded border text-xs hover:bg-gray-50 text-red-600">Delete</button>
                      <form id="delete-form-{{ $user->id }}" method="POST"
                            action="{{ route('admin.users.destroy', $user) }}" class="hidden">
                        @csrf @method('DELETE')
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="px-4 py-4 text-center text-gray-500">No users found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    {{-- RIGHT: Create panel --}}
    <div class="w-full lg:w-1/3">
      @include('admin.users.create') {{-- biarkan partial kamu, tampilannya akan match card kanan --}}
    </div>
  </div>
</div>

@push('scripts')
<script>
  function confirmDelete(id){
    if (confirm("Are you sure you want to delete this user?")) {
      document.getElementById('delete-form-' + id).submit();
    }
  }
</script>
@endpush
@endsection
