<?php

namespace App\Http\Controllers\Admin;

use App\Support\FormRules;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Distributor;
use App\Models\User;
use App\Support\Crm\Rbac;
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
        return view('admin.users.form', ['user' => new User, 'distributors' => $this->distributors()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, new User);
        $role = $data['role'];
        unset($data['role']);
        $user = User::create($data);
        $user->syncRoles([$role]);
        AuditLog::record('user.role_assigned', $user, [], ['role' => $role]);

        return redirect()->route('admin.users.index')->with('status', 'Admin user created.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user, 'distributors' => $this->distributors()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $role = $data['role'];
        unset($data['role']);
        if ($user->is($request->user()) && $role !== Rbac::CENTRAL_ADMIN && $user->isCentralAdmin()) {
            return back()->withInput()->with('error', "You can't remove your own Central Admin role.");
        }
        if ($user->is($request->user()) && ! $data['is_active']) {
            return back()->withInput()->with('error', "You can't deactivate your own account.");
        }

        $oldRole = $user->getRoleNames()->first();
        $user->update($data);
        $user->syncRoles([$role]);
        if ($oldRole !== $role) {
            AuditLog::record('user.role_changed', $user, ['role' => $oldRole], ['role' => $role]);
        }
        if ($user->wasChanged('is_active')) {
            AuditLog::record($user->is_active ? 'user.activated' : 'user.deactivated', $user);
        }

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
            'role' => ['required', Rule::in(array_keys(Rbac::ROLES))],
            'distributor_id' => ['nullable', 'required_if:role,'.Rbac::DISTRIBUTOR, 'integer', 'exists:distributors,id'],
        ], FormRules::messages() + ['distributor_id.required_if' => 'Choose the distributor this user belongs to.']) + [
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    private function distributors()
    {
        return Distributor::orderBy('company_name')->get(['id', 'company_name']);
    }
}
