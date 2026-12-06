<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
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
        $roleKeys = implode(',', array_keys(User::ROLES));
        $menuKeys = implode(',', array_keys(User::ALL_MENUS));

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'username' => 'required|string|max:80|alpha_dash|unique:users,username',
            'role' => "required|in:{$roleKeys}",
            'password' => 'required|string|min:6|max:100',
            'allowed_menus' => 'nullable|array',
            'allowed_menus.*' => "string|in:{$menuKeys}",
        ], [
            'username.unique' => 'Username sudah dipakai.',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, tanda hubung, atau garis bawah.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $allowedMenus = null;
        if ($data['role'] !== 'admin' && $request->boolean('custom_menus_submitted')) {
            $allowedMenus = array_values(array_unique($data['allowed_menus'] ?? []));
        }

        $created = User::create([
            'name' => trim($data['name']),
            'username' => strtolower(trim($data['username'])),
            'role' => $data['role'],
            'allowed_menus' => $allowedMenus,
            'is_active' => true,
            'email' => strtolower(trim($data['username'])).'@percetakan-sakinah.test',
            'password' => $data['password'],
        ]);
        ActivityLog::record('user', 'create', "Menambahkan akun {$created->username} ({$created->role})", $created, $created->username);

        return back()->with('success', "Akun {$data['username']} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $roleKeys = implode(',', array_keys(User::ROLES));
        $menuKeys = implode(',', array_keys(User::ALL_MENUS));

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'role' => "required|in:{$roleKeys}",
            'password' => 'nullable|string|min:6|max:100',
            'allowed_menus' => 'nullable|array',
            'allowed_menus.*' => "string|in:{$menuKeys}",
        ]);

        if ($user->id === $request->user()?->id && $data['role'] !== 'admin') {
            return back()->withErrors(['role' => 'Anda tidak dapat menurunkan role akun Anda sendiri.']);
        }

        $attrs = [
            'name' => trim($data['name']),
            'role' => $data['role'],
        ];

        if ($data['role'] === 'admin') {
            $attrs['allowed_menus'] = null;
        } elseif ($request->boolean('custom_menus_submitted')) {
            $attrs['allowed_menus'] = array_values(array_unique($data['allowed_menus'] ?? []));
        } elseif ($user->role !== $data['role']) {
            $attrs['allowed_menus'] = null;
        }

        if (! empty($data['password'])) {
            $attrs['password'] = $data['password'];
        }

        $user->update($attrs);
        ActivityLog::record('user', 'update', "Memperbarui akun {$user->username} ({$user->role})", $user, $user->username);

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
        ActivityLog::record('user', 'update', "Akun {$user->username} {$statusLabel}", $user, $user->username);

        return back()->with('success', "Akun {$user->username} berhasil {$statusLabel}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return back()->with('error', 'Akun yang sedang dipakai tidak dapat dihapus.');
        }

        $username = $user->username;
        $user->delete();
        ActivityLog::record('user', 'delete', "Menghapus akun {$username}", null, $username);

        return back()->with('success', "Akun {$username} dihapus.");
    }
}
