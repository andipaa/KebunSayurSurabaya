<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();

        // Panel web melayani Admin CS, Pemilik, dan Kasir.
        if (! in_array($user->role, [
            \App\Models\User::ROLE_ADMIN_CS,
            \App\Models\User::ROLE_PEMILIK,
            \App\Models\User::ROLE_KASIR,
        ], true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun dengan peran ini tidak memiliki akses ke Panel Customer Service.',
            ]);
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun Anda dinonaktifkan. Hubungi Pemilik.',
            ]);
        }

        $user->forceFill(['last_seen_at' => now()])->save();

        // Pemilik langsung diarahkan ke analitik; Admin CS & Kasir ke kotak masuk.
        return redirect()->intended(
            $user->isPemilik() ? route('analytics') : route('dashboard')
        );
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
