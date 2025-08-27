<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Priority; // SLA global per-priority
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    /**
     * List parent categories (with children & global priority).
     */
    public function index()
    {
        $parents = Category::with([
                'children' => fn($q) => $q->orderBy('name'),
                'priority:id,name,response_time_minutes', // tampilkan chip SLA global
            ])
            ->whereNull('parent_id')
            ->orderBy('name')
            ->paginate(20);

        // dropdown parent pada panel kanan (untuk buat sub-category)
        $parentOptions = Category::whereNull('parent_id')
            ->orderBy('name')
            ->get(['id','name']);

        // untuk select priority di panel create
        $priorities = Priority::ordered()->get(['id','name','response_time_minutes']);

        return view('admin.category.category', compact('parents', 'parentOptions', 'priorities'));
    }

    /**
     * Form edit kategori.
     */
    public function edit(Category $category)
    {
        // daftar priority untuk select (nullable)
        $priorities = Priority::ordered()->get(['id','name','response_time_minutes']);

        return view('admin.category.edit', compact('category', 'priorities'));
    }

    /**
     * Simpan kategori baru (priority_id opsional).
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'        => [
                'required','string','max:255',
                Rule::unique('categories')->where(
                    fn($q) => $q->where('parent_id', $request->parent_id)
                ),
            ],
            'parent_id'   => ['nullable','exists:categories,id'],
            'description' => ['nullable','string','max:1000'],
            'priority_id' => ['nullable','exists:priorities,id'], // <- boleh null
        ]);

        $name = trim($request->name);
        $slug = $this->generateUniqueSlug($name);

        DB::transaction(function () use ($request, $slug, $name) {
            Category::create([
                'name'        => strtoupper($name),
                'description' => $request->description,
                'parent_id'   => $request->parent_id,
                'slug'        => $slug,
                'priority_id' => $request->priority_id, // <- nullable
            ]);
        });

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category created successfully.');
    }

    /**
     * Update kategori (priority_id opsional).
     */
    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name'        => [
                'required','string','max:255',
                Rule::unique('categories')
                    ->where(fn($q) => $q->where('parent_id', $request->parent_id))
                    ->ignore($category->id),
            ],
            'description' => ['nullable','string','max:1000'],
            'parent_id'   => ['nullable','exists:categories,id','different:id'],
            'priority_id' => ['nullable','exists:priorities,id'], // <- boleh null
        ]);

        DB::transaction(function () use ($request, $category) {
            // update slug jika nama berubah (opsional)
            $incomingName = strtoupper(trim($request->name));
            if (!Str::of($category->name)->exactly($incomingName)) {
                $category->slug = $this->generateUniqueSlug($incomingName, $category->id);
            }

            $category->name        = $incomingName;
            $category->description = $request->description;
            $category->parent_id   = $request->parent_id;
            $category->priority_id = $request->priority_id; // <- nullable
            $category->save();
        });

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category updated successfully.');
    }

    /**
     * Hapus kategori (blok jika masih punya child).
     */
    public function destroy(Category $category)
    {
        if ($category->children()->exists()) {
            return back()->with('error', 'Cannot delete: category still has sub-categories.');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category deleted successfully.');
    }

    /**
     * JSON tree untuk picker di Create Ticket.
     * Tambahkan ?leaf=1 untuk hanya memilih daun.
     */
    public function tree(Request $request)
    {
        $leafOnly = (int) $request->query('leaf', 0) === 1;

        $parents = Category::with(['children' => fn($q) => $q->orderBy('name')])
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get(['id','name']);

        $toNode = function ($cat) use (&$toNode, $leafOnly) {
            $children = $cat->relationLoaded('children')
                ? $cat->children->map(fn($c) => $toNode($c))->values()->all()
                : [];

            return [
                'id'         => (string) $cat->id,
                'text'       => $cat->name,
                'selectable' => !$children || !$leafOnly,
                'children'   => $children,
            ];
        };

        return response()->json($parents->map(fn($p) => $toNode($p))->values());
    }

    /* =========================
     * Helpers
     * ========================= */
    private function generateUniqueSlug(string $name, $ignoreId = null): string
    {
        // slug dari original case (supaya rapi di URL)
        $base = Str::slug($name) ?: 'category';
        $slug = $base; $i = 2;

        do {
            $query = Category::where('slug', $slug);
            if ($ignoreId) $query->where('id', '!=', $ignoreId);
            $exists = $query->exists();
            if ($exists) $slug = $base.'-'.$i++;
        } while ($exists);

        return $slug;
    }
}
