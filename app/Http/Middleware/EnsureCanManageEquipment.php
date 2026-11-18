<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanManageEquipment
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->puedeGestionarEquipos(), 403, 'No tienes acceso a Gestión de equipos. Solicítalo al superadministrador.');

        return $next($request);
    }
}
