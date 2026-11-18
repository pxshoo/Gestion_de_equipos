<?php

namespace App\Http\Requests;

use App\Models\Candidato;
use App\Models\CargoPostulacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarCandidatosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Las rutas aplican auth y can_manage_hr.
    }

    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'chart_period' => ['nullable', 'string', Rule::in(['day', 'month', 'year'])],
            'search' => ['nullable', 'string', 'max:255'],
            'applied_position' => ['nullable', 'string', Rule::in([...array_keys(CargoPostulacion::opciones()), 'sin_cargo'])],
            'technical' => ['nullable', 'string', 'max:255'],
            'soft' => ['nullable', 'string', 'max:255'],
            'certification' => ['nullable', 'string', 'max:255'],
            'education' => ['nullable', 'string', 'max:255'],
            'experience_min' => ['nullable', 'integer', 'min:0', 'max:100'],
            'experience_max' => array_filter(['nullable', 'integer', 'min:0', 'max:100', $this->filled('experience_min') ? 'gte:experience_min' : null]),
            'certifications_state' => ['nullable', Rule::in(['yes', 'no', 'unknown'])],
            'status' => ['nullable', Rule::in(array_keys(Candidato::ESTADOS))],
            'processing' => ['nullable', Rule::in(['pending', 'processing', 'completed', 'failed'])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => array_filter(['nullable', 'date_format:Y-m-d', $this->filled('date_from') ? 'after_or_equal:date_from' : null]),
        ];
    }

    public function filters(): array
    {
        return array_filter(array_map(fn ($value) => is_string($value) ? trim($value) : $value, $this->safe()->except(['chart_period', 'page'])),
            fn ($value) => $value !== null && $value !== '');
    }

    public function chartPeriod(): string
    {
        return $this->validated('chart_period') ?: 'month';
    }
}
