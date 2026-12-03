<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class WaliKelasMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user || !$user->isGuru()) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk Guru Wali Kelas.');
        }

        $waliKelas = $user->waliKelasAktif();

        if (!$waliKelas) {
            return redirect()->route('guru.dashboard')
                ->with('error', 'Anda tidak terdaftar sebagai Wali Kelas pada Tahun Pelajaran aktif.');
        }

        $request->attributes->set('waliKelasAktif', $waliKelas);

        return $next($request);
    }
}