<?php

namespace App\Http\Controllers\Admin;

use App\Support\FormRules;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $users = User::query()
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'search' => $search]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User]);
    }

    public function store(Request $request): RedirectResponse
    {
        User::create($this->validated($request, new User));

        return redirect()->route('admin.users.index')->with('status', 'Admin user created.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('status', 'Admin user updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', "You can't delete your own account while signed in.");
        }

        if (User::count() <= 1) {
            return back()->with('error', 'At least one admin user must remain.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'Admin user deleted.');
    }

    private function validated(Request $request, User $user): array
    {
        return $request->validate([
            'name' => FormRules::personName(),
            'email' => [...FormRules::email(), Rule::unique('users', 'email')->ignore($user->id)],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'max:72', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
        ], FormRules::messages());
    }
}
