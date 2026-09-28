<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        if (! $request->user()->is_active) {
            auth()->logout();
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda dinonaktifkan oleh Administrator.',
            ]);
        }

        if (! empty($roles) && ! in_array($request->user()->role, $roles, true)) {
            abort(403, 'Akses Ditolak: Akun Anda (' . ucfirst($request->user()->role) . ') tidak memiliki wewenang untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
