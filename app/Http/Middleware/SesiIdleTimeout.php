<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengakhiri sesi pengguna secara otomatis jika tidak ada aktivitas
 * melebihi batas waktu yang ditentukan pada config('titipanak.idle_timeout_minutes').
 */
class SesiIdleTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $timeoutMenit = (int) config('titipanak.idle_timeout_minutes', 30);

        if ($timeoutMenit <= 0) {
            return $next($request);
        }

        $sekarang = now()->timestamp;
        $terakhirAktif = $request->session()->get('last_activity_at');

        if ($terakhirAktif !== null && ($sekarang - (int) $terakhirAktif) > ($timeoutMenit * 60)) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('warning', 'Sesi Anda telah berakhir otomatis karena lama tidak aktif. Silakan masuk kembali.');
        }

        $request->session()->put('last_activity_at', $sekarang);

        return $next($request);
    }
}
