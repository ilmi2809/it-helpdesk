@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto p-6">
    <h1 class="text-2xl font-bold text-gray-900 mb-2">Manage SLA Response Time</h1>
    <p class="text-sm text-gray-500 mb-6">Atur waktu response (menit) untuk setiap priority.</p>

    @if(session('success'))
        <div class="mb-4 p-3 rounded border border-emerald-200 bg-emerald-50 text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.priorities.updateAll') }}" class="space-y-4">
        @csrf
        @method('PUT')

        {{-- penting: bawa url asal supaya selesai update bisa balik ke Category --}}
        <input type="hidden" name="redirect" value="{{ $redirect ?? request('redirect') }}">

        <div class="bg-white border border-gray-100 rounded-xl p-5 shadow-sm space-y-4">
            @foreach($priorities as $p)
                <div class="flex items-center justify-between gap-4">
                    <div class="flex-1">
                        <p class="font-medium text-gray-900">{{ $p->name }}</p>
                        <p class="text-xs text-gray-500">Response time (minutes)</p>
                    </div>
                    <div class="w-32">
                        <input type="number" min="1" name="sla[{{ $p->id }}]"
                               value="{{ old('sla.'.$p->id, $p->response_time_minutes) }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-red-100 focus:border-red-300">
                    </div>
                </div>
            @endforeach
        </div>

        <div class="text-right pt-2">
            <button class="bg-gray-900 hover:bg-black text-white px-5 py-2 rounded-lg text-sm font-medium">
                Save Changes
            </button>
        </div>
    </form>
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
