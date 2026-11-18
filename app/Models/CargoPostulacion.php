<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CargoPostulacion extends Model
{
    protected $table = 'cargos_postulacion';

    protected $fillable = ['code', 'name', 'normalized_name', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public static function opciones(bool $soloActivos = false): array
    {
        return static::query()->when($soloActivos, fn ($query) => $query->where('is_active', true))
            ->orderBy('id')->pluck('name', 'code')->all();
    }
}
