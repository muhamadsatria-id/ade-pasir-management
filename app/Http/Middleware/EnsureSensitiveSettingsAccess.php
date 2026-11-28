<?php

namespace App\Http\Middleware;

use App\Support\SensitiveSettingsAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSensitiveSettingsAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! SensitiveSettingsAccess::allows($request->user())) {
            abort(403, 'Akses ditolak. Pengaturan ini hanya dapat diubah oleh admin atau owner.');
        }

        return $next($request);
    }
}
