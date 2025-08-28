@extends('layouts.app')

@section('content')
<style>
  :root{ scroll-behavior:smooth; }
  .child-box{ max-height:0; overflow:hidden; opacity:0; visibility:hidden; transition:max-height .3s ease, opacity .2s ease; }
  .child-box::-webkit-scrollbar{ width:8px; } .child-box::-webkit-scrollbar-thumb{ background:rgba(0,0,0,.25); border-radius:9999px; }
  .child-box:hover::-webkit-scrollbar-thumb{ background:rgba(0,0,0,.4); }
</style>

<div class="p-6 space-y-6" x-data="categoryUI()" x-init="init()">
  {{-- Header --}}
  <div class="flex items-center justify-between">
    <div>
      <h1 class="text-3xl font-bold text-gray-900">Manage Categories</h1>
      <p class="text-base text-gray-500">
        Atur kategori induk & sub-kategori. Response time diatur melalui 
        <span class="font-medium text-gray-700">Manage SLA</span>.
      </p>
    </div>
    <div>
      {{-- TOMBOL MANAGE SLA BERWARNA --}}
      <a href="{{ route('admin.priorities.index', ['redirect' => url()->current()]) }}"
         class="inline-flex items-center gap-2 bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded-lg text-sm font-medium shadow-sm">
        Manage SLA
      </a>
    </div>
  </div>

  {{-- TOAST SUCCESS (popup, auto-hide) --}}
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

  <div class="flex flex-col lg:flex-row gap-6">
    {{-- LEFT: List --}}
    <div class="w-full lg:w-2/3 bg-white border border-gray-100 rounded-xl shadow-sm">
      {{-- HAPUS alert inline lama (biar tidak dobel) --}}
      {{-- Toolbar --}}
      <div class="px-5 pt-4 pb-3 flex items-center justify-between">
        <div class="text-sm text-gray-500">Total: {{ $parents->total() }} parent</div>
        <div class="flex items-center gap-2">
          <button type="button" @click="expandAll()"   class="px-3 py-1.5 rounded-lg border text-sm hover:bg-gray-50">Expand all</button>
          <button type="button" @click="collapseAll()" class="px-3 py-1.5 rounded-lg border text-sm hover:bg-gray-50">Collapse</button>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-gray-50 text-gray-700 sticky top-0 z-10">
            <tr class="border-y border-gray-100">
              <th class="px-4 py-2 text-left w-12">No</th>
              <th class="px-4 py-2 text-left">Category</th>
              <th class="px-5 py-2 text-left">Description</th>
              <th class="px-5 py-2 text-left w-32">Priority</th>
              <th class="px-5 py-2 text-center w-40">Action</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-100">
          @foreach ($parents as $idx => $parent)
            @php $key = 'p-'.$parent->id; @endphp

            {{-- PARENT ROW --}}
            <tr class="hover:bg-gray-50" data-parent-row="{{ $key }}">
              <td class="px-4 py-3 align-top text-gray-500">{{ $parents->firstItem() + $idx }}</td>
              <td class="px-4 py-3 align-top">
                <button type="button"
                        class="inline-flex items-center gap-0.5 text-gray-900 font-semibold leading-snug"
                        @click="toggle('{{ $key }}')">
                  <span class="text-gray-500 w-3 text-center" x-text="opened['{{ $key }}'] ? '▾' : '▸'"></span>
                  <span class="text-[15px]">{{ $parent->name }}</span>
                  @if($parent->children->count())
                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-gray-100 text-gray-700">
                      {{ $parent->children->count() }} sub
                    </span>
                  @endif
                </button>
              </td>
              <td class="px-5 py-3 align-top text-gray-700">
                {{ $parent->description }}
              </td>
              <td class="px-5 py-3 align-top">
                @if($parent->priority)
                  @php
                    $clr = match($parent->priority->name) {
                      'Critical' => 'bg-red-100 text-red-700',
                      'High'     => 'bg-orange-100 text-orange-700',
                      'Moderate' => 'bg-amber-100 text-amber-700',
                      'Low'      => 'bg-emerald-100 text-emerald-700',
                      default    => 'bg-gray-100 text-gray-700'
                    };
                  @endphp
                  <span class="px-2 py-0.5 rounded-full text-[12px] {{ $clr }}">
                    {{ $parent->priority->name }}
                  </span>
                @else
                  <span class="text-gray-400 text-xs italic">—</span>
                @endif
              </td>
              <td class="px-5 py-3 align-top">
                <div class="flex items-center gap-2">
                  <a href="{{ route('admin.categories.edit', $parent) }}"
                    class="px-2.5 py-1 rounded border text-xs hover:bg-gray-50">Edit</a>
                  <form method="POST" action="{{ route('admin.categories.destroy', $parent) }}"
                        onsubmit="return confirm('Delete parent? (anak tidak ikut terhapus)')">
                    @csrf @method('DELETE')
                    <button class="px-2.5 py-1 rounded border text-xs hover:bg-gray-50 text-red-600">Delete</button>
                  </form>
                </div>
              </td>
            </tr>

            {{-- CHILDREN COLLAPSIBLE --}}
            <tr class="bg-gray-50/60">
              <td colspan="5" class="px-0">
                <div x-ref="box-{{ $key }}" data-child-box class="child-box">
                  <div class="px-5 pt-2 pb-4">
                    @if($parent->children->isEmpty())
                      <div class="px-4 py-3 text-gray-500 italic">Belum ada sub-category.</div>
                    @else
                      <ul class="space-y-1.5">
                        @foreach($parent->children as $child)
                          <li class="flex items-start justify-between gap-3 rounded-lg px-3 py-2 hover:bg-white">
                            <div class="flex-1 min-w-0">
                              <div class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400 mt-1"></span>
                                <span class="truncate text-gray-900 font-medium">{{ $child->name }}</span>
                              </div>
                              @if($child->description)
                                <p class="pl-5 text-gray-600 text-[13px] leading-snug">{{ $child->description }}</p>
                              @endif
                            </div>
                            <div class="shrink-0 flex items-center gap-2">
                              <a href="{{ route('admin.categories.edit', $child) }}"
                                 class="px-2 py-1 rounded border text-xs hover:bg-gray-50">Edit</a>
                              <form method="POST" action="{{ route('admin.categories.destroy', $child) }}"
                                    onsubmit="return confirm('Delete sub-category?')">
                                @csrf @method('DELETE')
                                <button class="px-2 py-1 rounded border text-xs hover:bg-gray-50 text-red-600">Delete</button>
                              </form>
                            </div>
                          </li>
                        @endforeach
                      </ul>
                    @endif
                  </div>
                </div>
              </td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>

      <div class="px-5 py-4">
        {{ $parents->links() }}
      </div>
    </div>

    {{-- RIGHT: Create panel --}}
    @include('admin.category._create_panel')
  </div>
</div>

<script>
function categoryUI(){
  return {
    opened:{},
    init(){},
    toggle(k){ this.opened[k]=!this.opened[k]; this.$nextTick(()=>this.sync(k,true)); },
    expandAll(){
      document.querySelectorAll('[data-parent-row]').forEach(tr=>{
        const k = tr.getAttribute('data-parent-row'); this.opened[k]=true;
      });
      this.$nextTick(()=>document.querySelectorAll('[data-parent-row]').forEach(tr=>{
        const k = tr.getAttribute('data-parent-row'); this.sync(k,false);
      }));
    },
    collapseAll(){
      Object.keys(this.opened).forEach(k=>this.opened[k]=false);
      document.querySelectorAll('[data-child-box]').forEach(b=>{
        b.style.maxHeight=0; b.style.opacity=0; b.style.visibility='hidden';
      });
    },
    sync(k, toView){
      const box = this.$refs['box-'+k]; if(!box) return;
      if(this.opened[k]){
        box.style.visibility='visible'; box.style.opacity=1;
        box.style.maxHeight = box.scrollHeight + 'px';
        if(toView) box.closest('tr').scrollIntoView({block:'nearest', behavior:'smooth'});
      }else{
        box.style.maxHeight=0; box.style.opacity=0; box.style.visibility='hidden';
      }
    }
  }
}
</script>
@endsection
