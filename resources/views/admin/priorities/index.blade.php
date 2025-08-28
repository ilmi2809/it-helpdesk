@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto">
    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">
            Manage SLA Response & Resolving Time
        </h1>
        <p class="text-sm text-gray-500">Atur waktu response dan resolving (menit) untuk setiap priority.</p>
    </div>

    {{-- Flash --}}
    @if(session('success'))
        <div class="mb-4 rounded-md bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    {{-- Errors --}}
    @if ($errors->any())
        <div class="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-700">
            <div class="font-medium mb-1">Terjadi kesalahan:</div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Card --}}
    <form method="POST" action="{{ route('admin.priorities.updateAll') }}"
          class="rounded-2xl border border-gray-200 bg-white/70 backdrop-blur p-0 shadow-sm overflow-hidden">
        @csrf

        {{-- Header row --}}
        <div class="grid grid-cols-1 sm:grid-cols-12 px-6 pt-6 pb-3 text-xs font-semibold text-gray-500">
            <div class="sm:col-span-6">Priority</div>
            <div class="sm:col-span-3">Response Time</div>
            <div class="sm:col-span-3">Resolving Time</div>
        </div>

        {{-- Divider --}}
        <div class="h-px bg-gray-200"></div>

        {{-- Rows --}}
        @foreach($priorities as $p)
            <div class="grid grid-cols-1 sm:grid-cols-12 items-center px-6 py-4">
                {{-- Priority name --}}
                <div class="sm:col-span-6 mb-3 sm:mb-0">
                    <div class="text-gray-900 font-medium">{{ $p->name }}</div>
                </div>

                {{-- Response input --}}
                <div class="sm:col-span-3 mb-3 sm:mb-0">
                    <label for="resp-{{ $p->id }}" class="sr-only">Response time (minutes) — {{ $p->name }}</label>
                    <div class="relative">
                        <input
                            id="resp-{{ $p->id }}"
                            type="number"
                            min="1"
                            name="priorities[{{ $p->id }}][response_time_minutes]"
                            value="{{ old("priorities.$p->id.response_time_minutes", $p->response_time_minutes) }}"
                            class="w-full sm:w-40 rounded-lg border border-gray-300 focus:border-gray-400 focus:ring-gray-400 px-3 py-2 pr-12 text-sm text-gray-900 placeholder-gray-400"
                            placeholder="min"
                            required
                        />
                        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-gray-400">min</span>
                    </div>
                </div>

                {{-- Resolve input --}}
                <div class="sm:col-span-3 mb-3 sm:mb-0">
                    <label for="resv-{{ $p->id }}" class="sr-only">Resolving time (minutes) — {{ $p->name }}</label>
                    <div class="relative">
                        <input
                            id="resv-{{ $p->id }}"
                            type="number"
                            min="1"
                            name="priorities[{{ $p->id }}][resolve_time_minutes]"
                            value="{{ old("priorities.$p->id.resolve_time_minutes", $p->resolve_time_minutes) }}"
                            class="w-full sm:w-40 rounded-lg border border-gray-300 focus:border-gray-400 focus:ring-gray-400 px-3 py-2 pr-12 text-sm text-gray-900 placeholder-gray-400"
                            placeholder="min"
                            required
                        />
                        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-gray-400">min</span>
                    </div>
                </div>
            </div>

            {{-- Row divider (kecuali terakhir) --}}
            @if(!$loop->last)
                <div class="h-px bg-gray-100"></div>
            @endif
        @endforeach

        {{-- Footer: note + button --}}
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 px-6 py-5">
            <p class="text-xs text-gray-400">
                *Catatan: perubahan berlaku untuk seluruh tiket baru (tiket lama tidak otomatis dihitung ulang kecuali di-update).
            </p>

            <div>
                @if (!empty($redirect))
                    <input type="hidden" name="redirect" value="{{ $redirect }}">
                @endif
                <button
                    type="submit"
                    class="inline-flex items-center rounded-lg bg-black px-5 py-2.5 text-sm font-medium text-white hover:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-300">
                    Save Changes
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
