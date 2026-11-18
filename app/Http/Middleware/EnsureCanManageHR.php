<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanManageHR
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->puedeGestionarRRHH(), 403, 'No tienes permisos para gestionar Recursos Humanos.');

        return $next($request);
    }
}
