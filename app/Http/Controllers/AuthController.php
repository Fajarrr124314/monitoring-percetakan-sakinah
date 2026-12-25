<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => 'required|string|max:120',
            'password' => 'required|string',
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $login = trim($credentials['username']);
        $password = $credentials['password'];
        $remember = $request->boolean('remember');

        $attempted = Auth::attempt(['username' => $login, 'password' => $password], $remember);

        if (! $attempted && filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $attempted = Auth::attempt(['email' => $login, 'password' => $password], $remember);
        }

        if ($attempted) {
            $user = Auth::user();
            if ($user && ! $user->isActive()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['username' => 'Akun Anda telah dinonaktifkan oleh Admin.'])
                    ->onlyInput('username');
            }

            $request->session()->regenerate();
            ActivityLog::record('auth', 'login', "Login ke sistem ({$user->username})", $user, $user->username, $user->name);

            $homeRoute = $user?->preferredHomeRouteName() ?? 'dashboard';
            $intended = redirect()->getIntendedUrl();
            if ($intended && $homeRoute !== 'dashboard') {
                $intendedPath = trim((string) parse_url($intended, PHP_URL_PATH), '/');
                if ($intendedPath === '') {
                    $request->session()->forget('url.intended');
                }
            }

            return redirect()->intended(route($homeRoute));
        }

        return back()
            ->withErrors(['username' => 'Username atau password tidak sesuai.'])
            ->onlyInput('username');
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($user = Auth::user()) {
            ActivityLog::record('auth', 'logout', "Logout dari sistem ({$user->username})", $user, $user->username, $user->name);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah keluar dari sistem.');
    }
}
