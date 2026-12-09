<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketLog;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $technicians = User::with('handledCategories')->where('role', 'it_support')->get();
        $otherUsers  = User::where('role', '!=', 'it_support')->get();
        $categories  = Category::all();

        return view('admin.users.users', compact('technicians', 'otherUsers', 'categories'));
    }

    public function create()
    {
        $categories = Category::all();
        return view('admin.users.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            'password'     => 'required|string|min:6',
            'role'         => 'required|in:' . implode(',', User::ROLES),
            'categories'   => 'nullable|array',
            'categories.*' => 'exists:categories,id',
        ]);

        $role = $request->role;

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'role'     => $role,
            'password' => Hash::make($request->password),
        ]);

        if ($role === 'it_support' && $request->has('categories')) {
            $user->handledCategories()->sync($request->categories);
        }

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        $categories = Category::all();
        $selectedCategories = $user->handledCategories->pluck('id')->toArray();

        return view('admin.users.edit', compact('user', 'categories', 'selectedCategories'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email,' . $user->id,
            'role'         => 'required|in:' . implode(',', User::ROLES),
            'categories'   => 'nullable|array',
            'categories.*' => 'exists:categories,id',
        ]);

        $role = $request->role;

        $user->update([
            'name'  => $request->name,
            'email' => $request->email,
            'role'  => $role,
        ]);

        if ($role === 'it_support') {
            $user->handledCategories()->sync($request->categories ?? []);
        } else {
            $user->handledCategories()->detach();
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        // Tickets and log entries are history; the database also refuses this delete.
        if (Ticket::where('user_id', $user->id)->exists() || TicketLog::where('user_id', $user->id)->exists()) {
            return back()->with('error', 'This user has tickets or ticket history and cannot be deleted.');
        }

        $user->handledCategories()->detach();
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }
}
