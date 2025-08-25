@extends('layouts.app')

@section('content')
<div class="p-6 space-y-6">
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
      <h1 class="text-3xl font-bold text-gray-900">Manage Users</h1>
      <p class="text-base text-gray-500">Create, edit, and organize user roles & categories</p>
    </div>
  </div>

  <div class="flex flex-col lg:flex-row gap-6">
    {{-- Tables --}}
    <div class="w-full lg:w-2/3 space-y-8">
      {{-- Technicians --}}
      <div class="bg-white border border-gray-100 rounded-xl shadow-sm p-5">
        <h2 class="text-lg font-semibold text-gray-900 mb-3">Technician & IT Support</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left border border-gray-200 rounded-lg overflow-hidden">
            <thead class="bg-gray-50 text-gray-700">
              <tr>
                <th class="px-4 py-2 border">No</th>
                <th class="px-4 py-2 border">Name</th>
                <th class="px-4 py-2 border">Email</th>
                <th class="px-4 py-2 border">Role</th>
                <th class="px-4 py-2 border">Categories</th>
                <th class="px-4 py-2 border text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($technicians as $index => $user)
                <tr class="border-b hover:bg-gray-50">
                  <td class="px-4 py-2">{{ $index + 1 }}</td>
                  <td class="px-4 py-2">{{ $user->name }}</td>
                  <td class="px-4 py-2">{{ $user->email }}</td>
                  <td class="px-4 py-2 capitalize">{{ $user->role }}</td>
                  <td class="px-4 py-2">
                    @if($user->categories->isEmpty())
                      <span class="text-gray-400">-</span>
                    @else
                      <div class="max-h-14 overflow-y-auto pr-1 space-y-1">
                        @foreach($user->categories as $cat)
                          <span class="inline-block text-[11px] px-2 py-0.5 rounded-full bg-gray-100 text-gray-700"
                                title="{{ $cat->name }}">{{ Str::upper($cat->name) }}</span>
                        @endforeach
                      </div>
                    @endif
                  </td>
                  <td class="px-4 py-2">
                    <div class="flex justify-center gap-2">
                      <a href="{{ route('admin.users.edit', $user) }}"
                         class="px-3 py-1 rounded-md bg-yellow-500 hover:bg-yellow-600 text-white">Edit</a>
                      <button onclick="confirmDelete({{ $user->id }})"
                              class="px-3 py-1 rounded-md bg-red-600 hover:bg-red-700 text-white">Delete</button>
                      <form id="delete-form-{{ $user->id }}" method="POST"
                            action="{{ route('admin.users.destroy', $user) }}" class="hidden">
                        @csrf @method('DELETE')
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="px-4 py-4 text-center text-gray-500">No technician/IT support users found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      {{-- Other users --}}
      <div class="bg-white border border-gray-100 rounded-xl shadow-sm p-5">
        <h2 class="text-lg font-semibold text-gray-900 mb-3">Other Users</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left border border-gray-200 rounded-lg overflow-hidden">
            <thead class="bg-gray-50 text-gray-700">
              <tr>
                <th class="px-4 py-2 border">No</th>
                <th class="px-4 py-2 border">Name</th>
                <th class="px-4 py-2 border">Email</th>
                <th class="px-4 py-2 border">Role</th>
                <th class="px-4 py-2 border text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($otherUsers as $index => $user)
                <tr class="border-b hover:bg-gray-50">
                  <td class="px-4 py-2">{{ $index + 1 }}</td>
                  <td class="px-4 py-2">{{ $user->name }}</td>
                  <td class="px-4 py-2">{{ $user->email }}</td>
                  <td class="px-4 py-2 capitalize">{{ $user->role }}</td>
                  <td class="px-4 py-2">
                    <div class="flex justify-center gap-2">
                      <a href="{{ route('admin.users.edit', $user) }}"
                         class="px-3 py-1 rounded-md bg-yellow-500 hover:bg-yellow-600 text-white">Edit</a>
                      <button onclick="confirmDelete({{ $user->id }})"
                              class="px-3 py-1 rounded-md bg-red-600 hover:bg-red-700 text-white">Delete</button>
                      <form id="delete-form-{{ $user->id }}" method="POST"
                            action="{{ route('admin.users.destroy', $user) }}" class="hidden">
                        @csrf @method('DELETE')
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="px-4 py-4 text-center text-gray-500">No users found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    {{-- Create form (partial) --}}
    @include('admin.users.create')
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
