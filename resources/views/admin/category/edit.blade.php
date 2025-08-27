@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto p-6">
  <div class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Edit Category</h1>
        <p class="text-sm text-gray-500">
          {{ $category->parent ? 'Sub-Category of '.$category->parent->name : 'Parent Category' }}
        </p>
      </div>
      <a href="{{ route('admin.categories.index') }}" class="text-sm text-red-600 hover:underline">← Back</a>
    </div>

    <form action="{{ route('admin.categories.update', $category->id) }}" method="POST" class="space-y-4">
      @csrf @method('PUT')

      {{-- Name --}}
      <div>
        <label class="block text-sm text-gray-600 mb-1">Category Name</label>
        <input type="text" name="name" value="{{ old('name', $category->name) }}"
               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300" required>
      </div>

      {{-- Description --}}
      <div>
        <label class="block text-sm text-gray-600 mb-1">Description</label>
        <textarea name="description" rows="3"
                  class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300">{{ old('description', $category->description) }}</textarea>
      </div>

      {{-- Priority hanya jika parent --}}
      @if(!$category->parent_id)
      <div>
        <label class="block text-sm text-gray-600 mb-1">Priority</label>
        <select name="priority_id"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base bg-white focus:ring-2 focus:ring-red-100 focus:border-red-300">
          <option value="">— Select Priority —</option>
          @foreach($priorities as $p)
            <option value="{{ $p->id }}" @selected(old('priority_id',$category->priority_id)==$p->id)>
              {{ $p->name }} ({{ $p->response_time_minutes }}m)
            </option>
          @endforeach
        </select>
        <p class="text-xs text-gray-500 mt-1">
          SLA response time diatur di
          <a href="{{ route('admin.priorities.index') }}" class="text-red-600 hover:underline">Priority SLA Management</a>.
        </p>
      </div>
      @endif

      {{-- Submit --}}
      <div class="pt-2 text-right">
        <button type="submit" class="inline-flex items-center bg-gray-900 hover:bg-black text-white px-5 py-2 rounded-lg text-base font-medium">
          Update
        </button>
      </div>
    </form>
  </div>
</div>
@endsection
