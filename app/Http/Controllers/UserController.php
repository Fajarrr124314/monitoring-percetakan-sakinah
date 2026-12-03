<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::orderBy('role')->orderBy('name')->get();

        return view('users.index', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'username' => 'required|string|max:80|alpha_dash|unique:users,username',
            'role' => 'required|in:admin,kasir',
            'password' => 'required|string|min:6|max:100',
        ], [
            'username.unique' => 'Username sudah dipakai.',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, tanda hubung, atau garis bawah.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        User::create([
            'name' => trim($data['name']),
            'username' => strtolower(trim($data['username'])),
            'role' => $data['role'],
            'is_active' => true,
            'email' => strtolower(trim($data['username'])).'@percetakan-sakinah.test',
            'password' => $data['password'],
        ]);

        return back()->with('success', "Akun {$data['username']} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'role' => 'required|in:admin,kasir',
            'password' => 'nullable|string|min:6|max:100',
        ]);

        if ($user->id === $request->user()?->id && $data['role'] !== 'admin') {
            return back()->withErrors(['role' => 'Anda tidak dapat menurunkan role akun Anda sendiri.']);
        }

        $attrs = [
            'name' => trim($data['name']),
            'role' => $data['role'],
        ];
        if (! empty($data['password'])) {
            $attrs['password'] = $data['password'];
        }

        $user->update($attrs);

        return back()->with('success', "Akun {$user->username} berhasil diperbarui.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return back()->with('error', 'Akun yang sedang Anda gunakan tidak dapat dinonaktifkan.');
        }

        $next = ! $user->isActive();
        $user->update(['is_active' => $next]);

        $statusLabel = $next ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('success', "Akun {$user->username} berhasil {$statusLabel}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return back()->with('error', 'Akun yang sedang dipakai tidak dapat dihapus.');
        }

        $username = $user->username;
        $user->delete();

        return back()->with('success', "Akun {$username} dihapus.");
    }
}
