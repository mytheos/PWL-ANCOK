<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Support\RoleHomeRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    /** Menampilkan formulir masuk akun. */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /** Memproses autentikasi dan mengarahkan pengguna sesuai perannya. */
    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        try {
            $authenticated = Auth::attempt($credentials, $remember);
        } catch (Throwable) {
            return back()
                ->withErrors(['email' => 'Layanan basis data belum aktif. Nyalakan MySQL/MariaDB terlebih dahulu untuk masuk.'])
                ->onlyInput('email');
        }

        if (! $authenticated) {
            return back()
                ->withErrors(['email' => 'Surel atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(RoleHomeRedirect::pathFor($request->user()));
    }

    /** Menampilkan formulir pendaftaran akun suporter baru. */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /** Mendaftarkan akun suporter baru (peran ditetapkan tetap di server). */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'role' => 'supporter',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('ticketing.index');
    }

    /** Mengeluarkan akun dari sesi aktif. */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('ticketing.index');
    }
}
