@props([
  'title' => '',
  'value' => '',
  'growth' => null,
])

<div class="bg-white border border-gray-100 rounded-lg shadow-sm p-4 flex flex-col justify-between">
  <div>
    <div class="text-sm font-medium text-gray-600">{{ $title }}</div>
    <div class="text-3xl font-extrabold text-gray-900 mt-2 leading-tight">{{ $value }}</div>
  </div>

  @if(!is_null($growth))
    @php
      $g = (float) $growth;
      $growthClass = $g > 0 ? 'text-emerald-600' : ($g < 0 ? 'text-rose-600' : 'text-gray-500');
      $growthIcon  = $g > 0 ? '↑' : ($g < 0 ? '↓' : '→');
    @endphp
    <div class="mt-2 text-xs font-medium {{ $growthClass }}">
      {{ $growthIcon }} {{ $growth }}%
    </div>
  @endif
</div>
