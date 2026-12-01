<?php

namespace App\Http\Middleware;

use App\Models\Business;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Un negocio suspendido queda fuera de línea en todas sus rutas ({slug}); solo el superadmin pasa. */
class EnsureBusinessActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $slug = $request->route('slug');

        if (is_string($slug)
            && !$request->user()?->is_admin
            && Business::where('slug', $slug)->where('is_active', false)->exists()) {
            return $request->expectsJson() || $request->is('api/*')
                ? response()->json(['ok' => false, 'message' => 'Este negocio está suspendido.'], 503)
                : response()->view('suspended', [], 503);
        }

        return $next($request);
    }
}
