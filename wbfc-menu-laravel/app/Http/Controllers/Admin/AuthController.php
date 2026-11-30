<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email admin wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $email = mb_strtolower(trim($credentials['email']));
        $password = $credentials['password'];
        $remember = $request->boolean('remember');

        $authenticated = Auth::attempt(['email' => $email, 'password' => $password], $remember);

        if (! $authenticated && trim($password) !== $password) {
            $authenticated = Auth::attempt(['email' => $email, 'password' => trim($password)], $remember);
        }

        if ($authenticated) {
            $request->session()->regenerate();

            return redirect()
                ->intended(route('admin.dashboard'))
                ->with('success', 'Selamat datang kembali, ' . Auth::user()->name . '.');
        }

        return back()
            ->withErrors([
                'email' => 'Email atau password tidak sesuai. Silakan periksa kembali kredensial admin WBFC.',
            ])
            ->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah keluar dari Panel Admin WBFC.');
    }
}
