<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-users');

        return view('users.index', ['users' => User::orderBy('name')->get(), 'roles' => Role::options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-users');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('users', 'name')],
            'role' => ['required', Rule::enum(Role::class)],
            'pin' => ['required', 'digits:5'],
        ]);

        User::create(['name' => trim($data['name']), 'role' => $data['role'], 'password' => $data['pin'], 'is_active' => true]);

        return back()->with('status', "User {$data['name']} dibuat.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('users', 'name')->ignore($user->id)],
            'role' => ['required', Rule::enum(Role::class)],
            'is_active' => ['nullable', 'boolean'],
            'pin' => ['nullable', 'digits:5'],
        ]);

        $isSelf = $user->is($request->user());
        $update = [
            'name' => trim($data['name']),
            // Admin tidak bisa menurunkan role / menonaktifkan dirinya sendiri.
            'role' => $isSelf ? $user->role : $data['role'],
            'is_active' => $isSelf ? true : $request->boolean('is_active'),
        ];
        if (! empty($data['pin'])) {
            $update['password'] = $data['pin'];
        }
        $user->update($update);

        return back()->with('status', "User {$user->name} diperbarui.".(! empty($data['pin']) ? ' PIN direset.' : ''));
    }
}
