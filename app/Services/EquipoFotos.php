<?php

namespace App\Services;

use App\Models\Equipo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class EquipoFotos
{
    public static function rules(bool $required = false): array
    {
        return [
            'fotos' => [$required ? 'required' : 'nullable', 'array', 'min:1', 'max:10'],
            'fotos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=10000,max_height=10000'],
        ];
    }

    public static function guardar(Equipo $equipo, array $files): void
    {
        if (! $files) return;
        $paths = [];
        try {
            DB::transaction(function () use ($equipo, $files, &$paths) {
                Equipo::whereKey($equipo->id)->lockForUpdate()->firstOrFail();
                if ($equipo->fotos()->count() + count($files) > 10) {
                    throw ValidationException::withMessages(['fotos' => 'Cada equipo puede tener hasta 10 fotos. Elimina alguna antes de agregar más.'])->errorBag('fotos');
                }
                foreach ($files as $file) {
                    $path = $file->store('equipos/'.$equipo->id, 'local');
                    if (! $path) throw new \RuntimeException('No se pudo guardar la foto.');
                    $paths[] = $path;
                    $equipo->fotos()->create(['ruta' => $path]);
                }
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($paths);
            throw $error;
        }
    }
}
