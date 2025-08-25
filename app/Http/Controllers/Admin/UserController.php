<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Category;

class UserController extends Controller
{
    public function index()
    {
        // ✅ ganti handledCategories -> categories
        $technicians = User::technicians()->with('categories')->get();
        $otherUsers  = User::where('role', '!=', 'it_support')->get();
        $categories  = Category::all();

        // kirim parent untuk form create jika form ada di halaman index
        $parentCategories = Category::whereNull('parent_id')
            ->orderBy('order')->orderBy('name')
            ->get(['id','name']);

        return view('admin.users.users', compact('technicians', 'otherUsers', 'categories', 'parentCategories'));
    }

    public function create()
    {
        $parentCategories = Category::whereNull('parent_id')
            ->orderBy('order')->orderBy('name')
            ->get(['id','name']);

        $categories = Category::all();

        return view('admin.users.create', [
            'categories'       => $categories,
            'parentCategories' => $parentCategories,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'         => ['required','string','max:255'],
            'email'        => ['required','email','unique:users,email'],
            'password'     => ['required','string','min:6'],
            'role'         => ['required','in:user,admin,helpdesk_agent,technician,it_support'],
            'categories'   => ['nullable','array'],
            'categories.*' => [
                // hanya parent category yang valid
                Rule::exists('categories','id')->where(fn($q) => $q->whereNull('parent_id')),
            ],
        ]);

        $role = $request->role === 'technician' ? 'it_support' : $request->role;

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'role'     => $role,
            'password' => Hash::make($request->password),
        ]);

        if ($role === 'it_support') {
            // ✅ ganti handledCategories -> categories
            $user->categories()->sync($request->input('categories', []));
        }

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        $categories = Category::whereNull('parent_id')
           ->orderBy('name')
           ->get(['id','name']);

        // ✅ gunakan relasi categories
        $selectedCategoryIds = $user->categories()
           ->whereNull('categories.parent_id')
           ->pluck('categories.id')
           ->toArray();

        // parent untuk panel category di edit
        $parentCategories = Category::whereNull('parent_id')
            ->orderBy('order')->orderBy('name')
            ->get(['id','name']);

        return view('admin.users.edit', compact('user','categories','selectedCategoryIds'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'        => ['required','string','max:255'],
            'email'       => ['required','email', Rule::unique('users','email')->ignore($user->id)],
            'role'        => ['required', Rule::in(['admin','helpdesk_agent','it_support','user'])],
            'categories'   => ['array'],
            'categories.*' => [
                'integer',
                Rule::exists('categories','id')->where(fn($q) => $q->whereNull('parent_id')),
            ],
          ]);

        $role = $request->role === 'technician' ? 'it_support' : $request->role;

        $user->update([
            'name'  => $data['name'],
            'email' => $data['email'],
            'role'  => $role,
        ]);

        if ($role === 'it_support') {
            $user->categories()->sync($data['categories'] ?? []);
        } else {
            $user->categories()->detach();
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        // ✅ ganti handledCategories -> categories
        $user->categories()->detach();
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }
}
