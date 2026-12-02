<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', ['users' => User::orderByDesc('active')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', Password::min(10)],
        ], [], ['name' => 'nome', 'email' => 'e-mail', 'role' => 'perfil', 'password' => 'senha']);

        User::create([...$data, 'email' => Str::lower($data['email']), 'active' => true]);

        return back()->with('status', "Usuário {$data['name']} criado.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'active' => ['nullable', 'boolean'],
            'password' => ['nullable', Password::min(10)],
        ], [], ['role' => 'perfil', 'password' => 'nova senha']);

        $active = $request->boolean('active');
        if ($user->is($request->user()) && ($data['role'] !== 'admin' || ! $active)) {
            return back()->withErrors(['role' => 'Você não pode tirar seu próprio acesso de administrador.']);
        }

        $changes = ['role' => $data['role'], 'active' => $active];
        if (! empty($data['password'])) {
            $changes['password'] = $data['password'];
        }
        $user->update($changes);

        return back()->with('status', "Usuário {$user->name} atualizado.");
    }
}
