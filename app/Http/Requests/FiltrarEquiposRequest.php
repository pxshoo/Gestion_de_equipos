<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FiltrarEquiposRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authentication and platform permissions are enforced by routes.
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'estado' => ['nullable', 'string', 'max:255'],
            'tipo' => ['nullable', 'string', 'max:255'],
            'departamento' => ['nullable', 'string', 'max:255'],
            'ordenar_por' => ['nullable', 'string', 'max:255'],
            'orden_direccion' => ['nullable', 'string', 'max:20'],
            'columns' => ['nullable', 'array', 'max:50'],
            'columns.*' => ['required', 'string', 'max:100'],
            'scope' => ['nullable', 'string', 'max:20'],
            'sort_by' => ['nullable', 'string', 'max:255'],
            'sort_dir' => ['nullable', 'string', 'max:20'],
        ];
    }
}
