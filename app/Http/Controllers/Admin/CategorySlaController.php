<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CategorySla;
use Illuminate\Http\Request;

class CategorySlaController extends Controller
{
    /** Form manage SLA per kategori (kotak terpisah) */
    public function edit(Category $category)
    {
        $sla = $category->slas()
            ->pluck('response_time_minutes', 'priority')
            ->toArray();

        // urutan fix
        $priorities = ['Critical','High','Moderate','Low'];

        return view('admin.category.sla', compact('category', 'sla', 'priorities'));
    }

    /** Simpan/update SLA */
    public function update(Request $request, Category $category)
    {
        $priorities = ['Critical','High','Moderate','Low'];

        $rules = ['sla' => ['sometimes','array']];
        foreach ($priorities as $p) {
            $rules["sla.$p"] = ['nullable','integer','min:1'];
        }
        $validated = $request->validate($rules);

        foreach ($priorities as $p) {
            $minutes = data_get($validated, "sla.$p");
            if ($minutes) {
                CategorySla::updateOrCreate(
                    ['category_id' => $category->id, 'priority' => $p],
                    ['response_time_minutes' => (int) $minutes]
                );
            } else {
                CategorySla::where('category_id', $category->id)
                    ->where('priority', $p)
                    ->delete();
            }
        }

        return back()->with('success', 'SLA updated.');
    }
}
