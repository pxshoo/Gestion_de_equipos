<?php

namespace App\Http\Controllers\RRHH;

use App\Http\Controllers\Controller;
use App\Models\CargoPostulacion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CargoPostulacionController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validateWithBag('positions', [
            'name' => ['required', 'string', 'max:120'],
        ], ['name.required' => 'Escribe el nombre del cargo.', 'name.max' => 'El cargo puede tener hasta 120 caracteres.']);
        $name = Str::squish($data['name']);
        $normalized = Str::lower(Str::ascii($name));
        Validator::make(['name' => $normalized], [
            'name' => ['required', Rule::unique('cargos_postulacion', 'normalized_name')],
        ], ['name.required' => 'Escribe el nombre del cargo.', 'name.unique' => 'Este cargo ya existe. Puedes activarlo en el listado.'])
            ->validateWithBag('positions');
        try {
            CargoPostulacion::create([
                'code' => 'cargo-'.Str::lower((string) Str::ulid()),
                'name' => $name, 'normalized_name' => $normalized, 'is_active' => true,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Este cargo ya existe. Puedes activarlo en el listado.'])->errorBag('positions');
        }

        return back()->with('position_status', 'Cargo agregado. Ya está disponible en el portal de postulaciones.');
    }

    public function updateStatus(Request $request, CargoPostulacion $cargo)
    {
        $data = $request->validateWithBag('positions', ['is_active' => ['required', 'boolean']]);
        $cargo->update(['is_active' => $data['is_active']]);

        return back()->with('position_status', $cargo->is_active
            ? 'Cargo publicado en el portal de postulaciones.'
            : 'Cargo pausado. Sus postulaciones anteriores se conservan.');
    }
}
