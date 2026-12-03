<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Support\Facades\Auth;

class NotifikasiController extends Controller
{
    public function baca($id)
    {
        $notif = Notifikasi::where('user_id', Auth::id())->findOrFail($id);

        if (!$notif->is_read) {
            $notif->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        return redirect($notif->url ?: url('/dashboard'));
    }

    public function bacaSemua()
    {
        Notifikasi::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function bersihkan()
    {
        Notifikasi::where('user_id', Auth::id())
            ->where('is_read', true)
            ->delete();

        return back()->with('success', 'Notifikasi yang sudah dibaca berhasil dibersihkan.');
    }
}