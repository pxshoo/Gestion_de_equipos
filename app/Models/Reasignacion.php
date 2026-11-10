<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reasignacion extends Model
{
    use HasFactory;

    protected $table = 'reasignaciones';

    protected $fillable = [
        'equipo_id',
        'codigo_inventario',
        'equipo_nombre',
        'tipo',
        'marca',
        'modelo',
        'asignado_anterior',
        'asignado_nuevo',
        'equipo_reasignado_anterior',
        'equipo_reasignado_nuevo',
        'ubicacion',
        'fecha_reasignacion',
        'cambiado_por_user_id',
        'cambiado_por_nombre',
    ];

    protected $casts = [
        'fecha_reasignacion' => 'datetime',
    ];

    public function getResponsableDestinoAttribute(): ?string
    {
        // Older imports stored the recipient in equipo_reasignado_nuevo.
        // A later explicit assignment change takes precedence over that value.
        if (filled($this->asignado_anterior) && $this->asignado_anterior !== $this->asignado_nuevo && filled($this->asignado_nuevo)) {
            return $this->asignado_nuevo;
        }

        return $this->equipo_reasignado_nuevo ?: ($this->asignado_nuevo ?: null);
    }

    public function getResponsableOrigenAttribute(): ?string
    {
        $destino = $this->responsable_destino;

        foreach ([$this->asignado_nuevo, $this->asignado_anterior, $this->equipo_reasignado_anterior] as $nombre) {
            if (filled($nombre) && $nombre !== $destino) {
                return $nombre;
            }
        }

        return null;
    }

    public function equipo()
    {
        return $this->belongsTo(Equipo::class);
    }

    public function cambiadoPor()
    {
        return $this->belongsTo(\App\Models\User::class, 'cambiado_por_user_id');
    }
}
