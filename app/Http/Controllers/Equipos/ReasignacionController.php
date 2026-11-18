<?php

namespace App\Http\Controllers\Equipos;

use App\Http\Controllers\Controller;

use App\Models\Reasignacion;
use Illuminate\Http\Request;

class ReasignacionController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['search' => ['nullable', 'string', 'max:255']]);
        $search = trim((string) $request->query('search', ''));

        $query = Reasignacion::query()->with('cambiadoPor');

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('codigo_inventario', 'like', "%{$search}%")
                    ->orWhere('equipo_nombre', 'like', "%{$search}%")
                    ->orWhere('asignado_anterior', 'like', "%{$search}%")
                    ->orWhere('asignado_nuevo', 'like', "%{$search}%")
                    ->orWhere('equipo_reasignado_anterior', 'like', "%{$search}%")
                    ->orWhere('equipo_reasignado_nuevo', 'like', "%{$search}%")
                    ->orWhere('cambiado_por_nombre', 'like', "%{$search}%")
                    ->orWhere('marca', 'like', "%{$search}%")
                    ->orWhere('modelo', 'like', "%{$search}%");
            });
        }

        $ultimasReasignaciones = (clone $query)
            ->orderByDesc('fecha_reasignacion')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
        $reasignaciones = $query->orderByDesc('fecha_reasignacion')->orderByDesc('id')->paginate(20)->withQueryString();

        $totalReasignaciones = Reasignacion::count();
        $ultimaReasignacion = Reasignacion::orderByDesc('fecha_reasignacion')->first();
        $equiposReasignados = Reasignacion::query()->distinct('equipo_id')->count('equipo_id');

        return view('Reasignaciones.index', compact(
            'reasignaciones',
            'ultimasReasignaciones',
            'totalReasignaciones',
            'ultimaReasignacion',
            'equiposReasignados'
        ))->with('search', $search);
    }
}
