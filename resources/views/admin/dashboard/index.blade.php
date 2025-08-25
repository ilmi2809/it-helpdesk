@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="p-6 space-y-6">
    {{-- Header --}}
    <div>
        <h1 class="text-3xl font-bold text-gray-900">Admin Dashboard</h1>
        <p class="text-base text-gray-500">Overview of tickets and SLA performance</p>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-dashboard-card
            title="Tickets Today"
            :value="$ticketsToday"
            :growth="$ticketsYesterday > 0 ? round((($ticketsToday - $ticketsYesterday) / $ticketsYesterday) * 100) : 0"
        />
        <x-dashboard-card
            title="Open Tickets"
            :value="$openTickets"
            :growth="$openTickets > 0 ? -2 : 0"
        />
        <x-dashboard-card
            title="Resolved"
            :value="$resolvedTickets"
            :growth="$resolvedTickets > 0 ? +10 : 0"
        />
        <x-dashboard-card
            title="SLA Breach"
            :value="$slaBreached"
            :growth="$slaBreached > 0 ? +1 : 0"
        />
    </div>


    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Tickets by Category --}}
        <div class="bg-white border border-gray-100 rounded-xl shadow-sm flex flex-col">
            <div class="flex items-center justify-between px-5 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-900">Tickets by Category</h2>
                <span class="text-sm text-gray-500">Last 7 Days</span>
            </div>

            <div class="px-5 pt-4 pb-5 flex-1">
                <div class="text-2xl font-bold text-gray-800 mb-4">{{ $weeklyTicketTotal }} Total</div>

                <div class="space-y-4 max-h-[300px] overflow-y-auto pr-1">
                    @forelse($parentCategoryStats as $row)
                        @php $pct = $maxParentTotal ? round(($row->total / $maxParentTotal) * 100) : 0; @endphp
                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-sm">
                                <span class="truncate text-gray-700 font-medium">{{ $row->parent_name }}</span>
                                <span class="ml-2 font-semibold text-gray-900">{{ $row->total }}</span>
                            </div>
                            <div class="h-2 w-full bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-2 rounded-full bg-red-500/80" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No data.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- SLA Compliance Rate --}}
        <div class="bg-white border border-gray-100 rounded-xl shadow-sm flex flex-col">
            <div class="flex items-center justify-between px-5 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-900">SLA Compliance Rate</h2>
                <span class="text-sm text-gray-500">Last 30 Days</span>
            </div>

            <div class="px-5 pt-5 pb-6 flex-1 flex flex-col justify-center">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                    {{-- Donut chart --}}
                    <div class="flex justify-center">
                        <div class="w-48 h-48">
                            <canvas id="slaChart"></canvas>
                        </div>
                    </div>

                    {{-- angka & legend --}}
                    <div class="text-center md:text-left">
                        <div class="text-4xl font-extrabold text-gray-900">{{ $slaRate }}%</div>
                        <div class="mt-1 text-base {{ (float)$slaGrowth >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $slaGrowth }}%
                        </div>

                        <div class="mt-5 space-y-2 text-sm text-gray-600">
                            <div class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                                <span>Within SLA</span>
                                <span class="ml-auto font-medium text-gray-900">{{ $compliant }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full bg-red-500"></span>
                                <span>Breached</span>
                                <span class="ml-auto font-medium text-gray-900">{{ $nonCompliant }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div> 
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function(){
  const el = document.getElementById('slaChart');
  if(!el || typeof Chart === 'undefined') return;

  new Chart(el, {
    type: 'doughnut',
    data: {
      labels: ['Compliant', 'Breached'],
      datasets: [{
        data: [{{ (int)$compliant }}, {{ (int)$nonCompliant }}],
        backgroundColor: ['#10B981', '#EF4444'],
        borderWidth: 0
      }]
    },
    options: {
      cutout: '70%',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: { enabled: true }
      }
    }
  });
})();
</script>
@endpush
