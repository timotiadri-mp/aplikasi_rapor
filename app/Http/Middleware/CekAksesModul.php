<?php

namespace App\Http\Middleware;

use App\Models\TugasTambahan;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CekAksesModul
{
    public function handle(Request $request, Closure $next, ?string $kodeModul = null): Response
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Administrator memiliki akses penuh ke semua modul
        if ($user->isAdmin()) {
            return $next($request);
        }

        if ($user->isGuru()) {
            $modulDimiliki = $user->modulTugasTambahan();

            // Jika parameter kode modul ditentukan pada route
            if ($kodeModul !== null && in_array($kodeModul, $modulDimiliki, true)) {
                return $next($request);
            }

            // Cocokkan pola URL request saat ini dengan daftar modul yang dimiliki guru
            $petaModul = TugasTambahan::daftarModulTersedia();
            foreach ($modulDimiliki as $kode) {
                $patterns = $petaModul[$kode]['url_patterns'] ?? [];
                foreach ($patterns as $pattern) {
                    if ($request->is($pattern)) {
                        return $next($request);
                    }
                }
            }
        }

        abort(403, 'Anda tidak memiliki hak akses Tugas Tambahan untuk membuka modul ini.');
    }
}