<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('pages.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $ownerEmail = config('auth.owner.email');
        $ownerPassword = config('auth.owner.password');

        if (filled($ownerEmail) && filled($ownerPassword)) {
            $owner = User::where('email', $ownerEmail)->first();
            if (! $owner) {
                User::create([
                    'name' => config('auth.owner.name', 'Ibnu Said'),
                    'email' => $ownerEmail,
                    'password' => $ownerPassword,
                ]);
            } elseif (! Hash::check($ownerPassword, $owner->password)) {
                $owner->update(['password' => $ownerPassword]);
            }
        } elseif (User::count() === 0) {
            return back()->withErrors([
                'email' => 'Akun pemilik belum dikonfigurasi. Isi ADMIN_EMAIL dan ADMIN_PASSWORD pada Environment Variables.',
            ])->onlyInput('email');
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()
                ->intended(route('transactions.index'))
                ->with('success', 'Berhasil masuk sebagai pemilik.');
        }

        return back()->withErrors([
            'email' => 'Email atau password tidak sesuai.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('dashboard')
            ->with('success', 'Anda telah keluar dari mode pemilik.');
    }

    public function migrateDb(): string
    {
        Artisan::call('migrate', ['--force' => true]);

        return nl2br(e(Artisan::output()));
    }
}
