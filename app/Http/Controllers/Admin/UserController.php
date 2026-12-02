<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => User::orderByDesc('active')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:200', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(10), 'max:72'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ]);
        User::create($data + ['active' => true]);

        return back()->with('status', 'Staff added · ဝန်ထမ်း ထည့်ပြီးပါပြီ');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['nullable', Rule::in(array_keys(User::ROLES))],
            'active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', Password::min(10), 'max:72'],
        ]);
        $changes = array_filter([
            'role' => $data['role'] ?? null,
            'password' => $data['password'] ?? null,
        ], fn ($v) => $v !== null);
        if ($request->has('active')) {
            $changes['active'] = $request->boolean('active');
        }
        $user->update($changes);

        return back()->with('status', 'Saved · သိမ်းပြီးပါပြီ');
    }
}
