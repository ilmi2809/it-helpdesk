@extends('layouts.app')

@section('content')
<style>
  :root{ scroll-behavior:smooth; }
  .child-box{ max-height:0; overflow:hidden; opacity:0; visibility:hidden; transition:max-height .3s ease, opacity .2s ease; }
  .child-box::-webkit-scrollbar{ width:8px; } .child-box::-webkit-scrollbar-thumb{ background:rgba(0,0,0,.25); border-radius:9999px; }
  .child-box:hover::-webkit-scrollbar-thumb{ background:rgba(0,0,0,.4); }
</style>

<div class="p-6 space-y-6" x-data="categoryUI()" x-init="init()">
  <div>
    <h1 class="text-3xl font-bold text-gray-900">Manage Categories</h1>
    <p class="text-base text-gray-500">Atur kategori induk & sub-kategori</p>
  </div>

  <div class="flex flex-col lg:flex-row gap-6">
    {{-- LEFT: List --}}
    <div class="w-full lg:w-2/3 bg-white border border-gray-100 rounded-xl shadow-sm">
      @if(session('success'))
        <div class="px-5 pt-4">
          <div class="mb-4 p-3 rounded-lg border border-emerald-200 text-emerald-700 bg-emerald-50">{{ session('success') }}</div>
        </div>
      @endif
      @if(session('error'))
        <div class="px-5 pt-4">
          <div class="mb-4 p-3 rounded-lg border border-red-200 text-red-700 bg-red-50">{{ session('error') }}</div>
        </div>
      @endif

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
              <th class="px-5 py-2 text-left w-16">No</th>
              <th class="px-5 py-2 text-left">Category</th>
              <th class="px-5 py-2 text-left">Description</th>
              <th class="px-5 py-2 text-left w-44">Action</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-100">
          @foreach ($parents as $idx => $parent)
            @php $key = 'p-'.$parent->id; @endphp

            {{-- PARENT ROW --}}
            <tr class="hover:bg-gray-50" data-parent-row="{{ $key }}">
              <td class="px-5 py-3 align-top text-gray-500">{{ $parents->firstItem() + $idx }}</td>
              <td class="px-5 py-3 align-top">
                <button type="button"
                        class="inline-flex items-center gap-2 text-gray-900 font-semibold leading-snug"
                        @click="toggle('{{ $key }}')">
                  <span class="text-gray-500 w-4 text-center" x-text="opened['{{ $key }}'] ? '▾' : '▸'"></span>
                  <span class="text-[15px]">{{ $parent->name }}</span>
                  @if($parent->children->count())
                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-gray-100 text-gray-700">
                      {{ $parent->children->count() }} sub
                    </span>
                  @endif
                </button>
              </td>
              <td class="px-5 py-3 align-top text-gray-700">{{ $parent->description }}</td>
              <td class="px-5 py-3 align-top">
                {{-- compact inline actions --}}
                <div class="flex items-center gap-1">
                  <a href="{{ route('admin.categories.edit', $parent) }}"
                     class="px-2.5 py-1 rounded bg-yellow-500 hover:bg-yellow-600 text-white text-xs">Edit</a>
                  <form method="POST" action="{{ route('admin.categories.destroy', $parent) }}"
                        onsubmit="return confirm('Delete parent? (anak tidak ikut terhapus)')">
                    @csrf @method('DELETE')
                    <button class="px-2.5 py-1 rounded bg-red-600 hover:bg-red-700 text-white text-xs">Delete</button>
                  </form>
                </div>
              </td>
            </tr>

            {{-- CHILDREN COLLAPSIBLE --}}
            <tr class="bg-gray-50/60">
              <td colspan="4" class="px-0">
                <div x-ref="box-{{ $key }}" data-child-box class="child-box">
                  <div class="px-5 pt-2 pb-4">
                    @if($parent->children->isEmpty())
                      <div class="px-4 py-3 text-gray-500 italic">Belum ada sub-category.</div>
                    @else
                      <ul class="space-y-1.5">
                        @foreach($parent->children as $j => $child)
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
                            {{-- compact inline actions --}}
                            <div class="shrink-0 flex items-center gap-1">
                              <a href="{{ route('admin.categories.edit', $child) }}"
                                 class="px-2 py-1 rounded bg-yellow-500 hover:bg-yellow-600 text-white text-xs">Edit</a>
                              <form method="POST" action="{{ route('admin.categories.destroy', $child) }}"
                                    onsubmit="return confirm('Delete sub-category?')">
                                @csrf @method('DELETE')
                                <button class="px-2 py-1 rounded bg-red-600 hover:bg-red-700 text-white text-xs">Delete</button>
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

    {{-- RIGHT: Create panel (partial) --}}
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
