<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['cari' => ['nullable', 'string', 'max:100']]);

        return view('users.index', [
            'search' => $data['cari'] ?? null,
            'users' => User::when($data['cari'] ?? null, fn ($q, $term) => $q->whereAny(['name', 'email', 'unit'], 'like', "%$term%"))
                ->orderByDesc('is_active')->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        User::create($request->validated());

        return redirect()->route('users.index')->with('success', 'Pengguna ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.form', ['user' => $user]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        // Memakai objek dari sesi, supaya admin yang mengganti sandinya sendiri tidak ikut keluar.
        $user = $user->is($request->user()) ? $request->user() : $user;
        // Kata sandi yang dikosongkan berarti tidak diganti.
        $user->update(array_filter($request->validated(), fn ($value, $key) => $key !== 'password' || filled($value), ARRAY_FILTER_USE_BOTH));

        return redirect()->route('users.index')->with('success', 'Perubahan pengguna disimpan.');
    }
}
