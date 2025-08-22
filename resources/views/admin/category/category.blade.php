@extends('layouts.app')

@section('content')
<style>
  :root{ scroll-behavior:smooth; }
  /* kontainer anak (sub-category) dengan transisi halus */
  .child-box{
    max-height: 0;
    overflow: hidden;
    opacity: 0;
    visibility: hidden;
    transition: max-height .4s ease, opacity .25s ease;
  }
  /* scrollbar tipis */
  .child-box::-webkit-scrollbar{ width: 8px; }
  .child-box::-webkit-scrollbar-thumb{ background: rgba(0,0,0,.25); border-radius:9999px; }
  .child-box:hover::-webkit-scrollbar-thumb{ background: rgba(0,0,0,.4); }
</style>

<div class="p-1">
  <h1 class="text-2xl font-bold text-gray-800 mb-4">Manage Category</h1>

  <div class="flex flex-col lg:flex-row gap-6">

    {{-- PANEL LIST --}}
    <div class="w-full lg:w-3/4 bg-white p-6 rounded shadow"
         x-data="categoryUI()" x-init="init()">
      {{-- flash --}}
      @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">{{ session('success') }}</div>
      @endif
      @if(session('error'))
        <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">{{ session('error') }}</div>
      @endif

      {{-- tools --}}
      <div class="flex items-center justify-end gap-2 mb-3">
        <button type="button" @click="expandAll()"
                class="px-3 py-1 rounded bg-gray-100 hover:bg-gray-200 text-sm">Expand all</button>
        <button type="button" @click="collapseAll()"
                class="px-3 py-1 rounded bg-gray-100 hover:bg-gray-200 text-sm">Collapse</button>
      </div>

      <table class="w-full text-sm border">
        <thead>
          <tr class="bg-gray-50">
            <th class="px-4 py-2 border" style="width:60px">#</th>
            <th class="px-4 py-2 border text-left">Parent Category</th>
            <th class="px-4 py-2 border text-left">Description</th>
            <th class="px-4 py-2 border" style="width:220px">Action</th>
          </tr>
        </thead>
        <tbody>
        @foreach ($parents as $idx => $parent)
          @php $key = 'p-'.$parent->id; @endphp

          {{-- ROW PARENT --}}
          <tr data-parent-row="{{ $key }}">
            <td class="px-4 py-2">{{ $parents->firstItem() + $idx }}</td>
            <td class="px-4 py-2 text-left">
              <button type="button" class="text-left w-full"
                      @click="toggle('{{ $key }}')">
                <span x-text="opened['{{ $key }}'] ? '▾' : '▸'"></span>
                {{ $parent->name }}
              </button>
            </td>
            <td class="px-4 py-2 text-left">{{ $parent->description }}</td>
            <td class="px-4 py-2">
              <a href="{{ route('admin.categories.edit', $parent) }}"
                 class="bg-yellow-400 hover:bg-yellow-500 text-white px-3 py-1 rounded">Edit</a>
              <form method="POST" action="{{ route('admin.categories.destroy', $parent) }}" class="inline">
                @csrf @method('DELETE')
                <button class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded ml-1"
                        onclick="return confirm('Delete parent?')">Delete</button>
              </form>
            </td>
          </tr>

          {{-- ROW CHILDREN (collapse dengan transisi) --}}
          <tr>
            <td colspan="4" class="bg-gray-50">
              <div x-ref="box-{{ $key }}" data-child-box class="child-box">
                <div class="pb-3 px-1">
                  <table class="w-full text-xs">
                    <thead>
                      <tr class="text-gray-600">
                        <th style="width:60px">#</th>
                        <th>Sub-Category</th>
                        <th>Description</th>
                        <th style="width:220px">Action</th>
                      </tr>
                    </thead>
                    <tbody>
                    @forelse($parent->children as $j => $child)
                      <tr>
                        <td>{{ $j+1 }}</td>
                        <td>{{ $child->name }}</td>
                        <td>{{ $child->description }}</td>
                        <td>
                          <a href="{{ route('admin.categories.edit', $child) }}"
                             class="bg-yellow-400 hover:bg-yellow-500 text-white px-2 py-1 rounded">Edit</a>
                          <form method="POST" action="{{ route('admin.categories.destroy', $child) }}" class="inline">
                            @csrf @method('DELETE')
                            <button class="bg-red-600 hover:bg-red-700 text-white px-2 py-1 rounded ml-1"
                                    onclick="return confirm('Delete sub-category?')">Delete</button>
                          </form>
                        </td>
                      </tr>
                    @empty
                      <tr><td colspan="4" class="text-gray-500 italic">Belum ada sub-category.</td></tr>
                    @endforelse
                    </tbody>
                  </table>
                </div>
              </div>
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>

      <div class="mt-3">
        {{ $parents->links() }}
      </div>
    </div>

    {{-- PANEL CREATE --}}
    @include('admin.category.create')
  </div>
</div>

<script>
function categoryUI(){
  return {
    opened: {},

    init(){ /* bisa dipakai kalau mau open default */ },

    toggle(key){
      this.opened[key] = !this.opened[key];
      this.$nextTick(() => this.syncHeight(key, true));
    },

    expandAll(){
      document.querySelectorAll('[data-parent-row]').forEach(tr=>{
        const key = tr.getAttribute('data-parent-row');
        this.opened[key] = true;
      });
      this.$nextTick(() => {
        document.querySelectorAll('[data-parent-row]').forEach(tr=>{
          const key = tr.getAttribute('data-parent-row');
          this.syncHeight(key, false);
        });
      });
    },

    collapseAll(){
      for (const k in this.opened) this.opened[k] = false;
      document.querySelectorAll('[data-child-box]').forEach(box=>{
        box.style.maxHeight = 0;
        box.style.opacity   = 0;
        box.style.visibility= 'hidden';
      });
    },

    syncHeight(key, scrollIntoView){
      const box = this.$refs['box-'+key];
      if (!box) return;
      if (this.opened[key]){
        box.style.visibility = 'visible';
        box.style.opacity = 1;
        // set ke scrollHeight agar animasi tinggi halus
        box.style.maxHeight = box.scrollHeight + 'px';
        if (scrollIntoView){
          // pastikan parent tetap terlihat saat dibuka
          box.closest('tr').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
      } else {
        box.style.maxHeight = 0;
        box.style.opacity = 0;
        box.style.visibility = 'hidden';
      }
    }
  }
}
</script>
@endsection
