{{-- resources/views/admin/category/sla.blade.php --}}
@extends('layouts.app')

@section('title', 'Manage SLA – '.$category->name)

@section('content')
<div class="max-w-2xl mx-auto px-6 py-6">
  <div class="mb-4 text-sm text-gray-500">
    <a href="{{ route('admin.categories.index') }}" class="text-red-600 hover:underline">Categories</a>
    <span class="mx-1">/</span> <span>Manage SLA</span>
  </div>

  <div class="bg-white border border-gray-100 rounded-xl p-6">
    <div class="flex items-center justify-between mb-2">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">SLA Response Time</h1>
        <p class="text-sm text-gray-500">Category: <span class="font-medium">{{ $category->name }}</span></p>
      </div>
      <a href="{{ route('admin.categories.index') }}" class="text-sm text-red-600 hover:underline">← Back</a>
    </div>

    @if(session('success'))
      <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 px-3 py-2 text-sm">
        {{ session('success') }}
      </div>
    @endif

    <form method="POST" action="{{ route('admin.categories.sla.update', $category->id) }}" class="space-y-4">
      @csrf @method('PUT')

      <p class="text-sm text-gray-600">Isi dalam <b>menit</b>. Kosongkan jika tidak ingin menetapkan SLA untuk level tertentu.</p>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @foreach($priorities as $p)
          <div class="border border-gray-100 rounded-lg p-4">
            <label class="block text-sm font-medium text-gray-900 mb-1">{{ $p }}</label>
            <input type="number" min="1" name="sla[{{ $p }}]"
                   value="{{ old("sla.$p", $sla[$p] ?? '') }}"
                   class="w-full border border-gray-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-red-100 focus:border-red-300">
            @error("sla.$p")
              <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
          </div>
        @endforeach
      </div>

      <div class="pt-2 text-right">
        <button class="inline-flex items-center bg-gray-900 hover:bg-black text-white px-5 py-2 rounded-lg text-base font-medium">
          Save
        </button>
      </div>
    </form>
  </div>
</div>
@endsection
