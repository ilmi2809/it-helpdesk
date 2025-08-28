@extends('layouts.app')

@section('content')
<div class="max-w-md mx-auto p-6">
  <div class="bg-white border rounded-xl shadow-sm p-6">
    <h1 class="text-xl font-bold text-gray-900 mb-4">Edit Priority: {{ $priority->name }}</h1>

    <form method="POST" action="{{ route('admin.priorities.update', $priority->id) }}" class="space-y-4">
      @csrf
      @method('PUT')

      {{-- penting: bawa url asal supaya selesai update bisa balik --}}
      <input type="hidden" name="redirect" value="{{ $redirect ?? request('redirect') }}">

      <div>
        <label class="block text-sm atext-gray-600 mb-1">Response Time (minutes)</label>
        <input type="number" name="response_time_minutes"
               value="{{ old('response_time_minutes', $priority->response_time_minutes) }}"
               min="1"
               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-base focus:ring-2 focus:ring-red-100 focus:border-red-300"
               required>
        @error('response_time_minutes')
          <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
        @enderror
      </div>

      <div class="text-right">
        <button type="submit" class="bg-gray-900 hover:bg-black text-white px-5 py-2 rounded-lg text-sm font-medium">
          Update
        </button>
      </div>
    </form>
  </div>
</div>

@if(session('success'))
  <div x-data="{ open: true }"
       x-init="setTimeout(() => open = false, 3000)"
       x-show="open"
       x-transition
       class="fixed bottom-4 right-4 z-50">
    <div class="flex items-start gap-3 bg-emerald-600 text-white px-4 py-3 rounded-lg shadow-lg">
      <span class="text-xl">✅</span>
      <div class="pr-6">
        <p class="font-semibold leading-tight">Berhasil</p>
        <p class="text-sm opacity-90">{{ session('success') }}</p>
      </div>
      <button @click="open=false" class="absolute top-2 right-2 text-white/80 hover:text-white">✕</button>
    </div>
  </div>
@endif

@endsection
