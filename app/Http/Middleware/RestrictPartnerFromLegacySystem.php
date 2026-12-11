<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictPartnerFromLegacySystem
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role?->nama_role === 'PIC Mitra') {
            if ($request->routeIs('dashboard')) {
                return redirect()->route('crm.partner.dashboard');
            }

            abort(403);
        }

        return $next($request);
    }
}
