<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectBerdasarkanRole(Auth::user());
        }

        $pengaturan = Pengaturan::where('is_active', true)->first();

        return view('auth.login', compact('pengaturan'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required'    => 'Username atau Email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $loginInput = trim($credentials['login']);
        $fieldType  = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $remember   = $request->boolean('remember');

        if (Auth::attempt([$fieldType => $loginInput, 'password' => $credentials['password']], $remember)) {
            $request->session()->regenerate();

            return $this->redirectBerdasarkanRole(Auth::user());
        }

        return back()
            ->withInput($request->only('login', 'remember'))
            ->withErrors([
                'login' => 'Username/Email atau kata sandi yang Anda masukkan salah.',
            ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sistem.');
    }

    protected function redirectBerdasarkanRole($user)
    {
        if ($user->isAdmin()) {
            return redirect()->intended(url('/'));
        }

        // Untuk tahap berikutnya (Guru & Wali Kelas)
        return redirect()->intended(url('/guru/dashboard'));
    }
}