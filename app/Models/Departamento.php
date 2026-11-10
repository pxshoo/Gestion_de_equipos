<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Departamento extends Model
{
    protected $fillable = ['nombre', 'clave'];

    public static function resolver(string $nombre): self
    {
        $nombre = Str::squish($nombre);

        return static::firstOrCreate(
            ['clave' => Str::lower(Str::ascii($nombre))],
            ['nombre' => $nombre],
        );
    }
}
