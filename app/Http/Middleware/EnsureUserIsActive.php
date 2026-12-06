<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Pastikan pengguna yang sedang login masih berstatus aktif.
     * Jika tidak aktif, akhiri sesi secara otomatis pada request berikutnya.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi diakhiri karena akun Anda dinonaktifkan.',
                ], Response::HTTP_FORBIDDEN);
            }

            return redirect()
                ->route('login')
                ->withErrors([
                    'username' => 'Sesi Anda diakhiri karena akun dinonaktifkan. Silakan hubungi admin depot.',
                ]);
        }

        return $next($request);
    }
}
