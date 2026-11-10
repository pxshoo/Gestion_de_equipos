<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Equipo extends Model
{
    use HasFactory;

    public function fotos()
    {
        return $this->hasMany(EquipoFoto::class)->orderBy('id');
    }

    public function ultimaReasignacion()
    {
        return $this->hasOne(Reasignacion::class)->ofMany([
            'fecha_reasignacion' => 'max',
            'id' => 'max',
        ]);
    }

    public function getExEquipoDeAttribute($value): ?string
    {
        return $value ?? $this->ultimaReasignacion?->asignado_anterior;
    }

    protected $fillable = [
        'ex_equipo_de',
        'departamento',
        'categoria',
        'codigo_inventario',
        'tipo',
        'marca',
        'modelo',
        'numero_serie',
        'nombre',
        'usuario_pc',
        'procesador',
        'tipo_disco_duro',
        'ram_instalada',
        'pantalla_externa',
        'marca_monitor',
        'modelo_monitor',
        'numero_serie_monitor',
        'marca_monitor2',
        'modelo_monitor2',
        'numero_serie_monitor2',
        'teclado',
        'mouse',
        'base_notebook',
        'onedrive_funcionando',
        'respaldo_onedrive',
        'asignado_a',
        'equipo_reasignado_a',
        'ubicacion',
        'valoracion_equipo',
        'valoracion_monitor',
        'valoracion_equipo_actual',
        'valoracion_equipo_actual_numero',
        'mantencion_realizada',
        'estado',
        'observaciones',
    ];
}
