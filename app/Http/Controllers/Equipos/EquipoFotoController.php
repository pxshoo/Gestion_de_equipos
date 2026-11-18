<?php

namespace App\Http\Controllers\Equipos;

use App\Http\Controllers\Controller;

use App\Models\Equipo;
use App\Models\EquipoFoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EquipoFotoController extends Controller
{
    public function store(Request $request, Equipo $equipo)
    {
        abort_unless($request->user()?->puedeEditar(), 403);
        $request->validateWithBag('fotos', [
            'fotos' => ['required', 'array', 'min:1', 'max:10'],
            'fotos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=10000,max_height=10000'],
        ], [
            'fotos.required' => 'Selecciona al menos una foto.',
            'fotos.max' => 'Puedes subir hasta 10 fotos por equipo.',
            'fotos.*.image' => 'Cada archivo debe ser una imagen.',
            'fotos.*.mimes' => 'Usa fotos JPG, PNG o WebP.',
            'fotos.*.max' => 'Cada foto debe pesar como máximo 5 MB.',
        ]);
        \App\Services\EquipoFotos::guardar($equipo, $request->file('fotos'));
        return back()->with('status', 'Fotos guardadas correctamente.');
    }

    public function show(Equipo $equipo, EquipoFoto $foto)
    {
        abort_unless($foto->equipo_id === $equipo->id, 404);
        abort_unless(Storage::disk('local')->exists($foto->ruta), 404);
        return response()->file(Storage::disk('local')->path($foto->ruta), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(Request $request, Equipo $equipo, EquipoFoto $foto)
    {
        abort_unless($request->user()?->puedeEditar(), 403);
        abort_unless($foto->equipo_id === $equipo->id, 404);
        Storage::disk('local')->delete($foto->ruta);
        $foto->delete();
        return back()->with('status', 'Foto eliminada.');
    }
}
