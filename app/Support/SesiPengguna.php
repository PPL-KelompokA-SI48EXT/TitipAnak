<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SesiPengguna
{
    /** Keluarkan pengguna dan matikan sesinya (sesi lama tidak bisa dipakai lagi, token CSRF diganti). */
    public static function akhiri(Request $request): void
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
