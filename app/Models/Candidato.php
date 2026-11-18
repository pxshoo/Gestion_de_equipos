<?php

namespace App\Models;

use App\Services\CvEducationResolver;
use App\Services\CvTitleNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Candidato extends Model
{
    // Códigos iniciales conservados para compatibilidad; el catálogo vivo está en CargoPostulacion.
    public const CARGOS_POSTULACION = [
        'informatica' => 'Practicante de Informática',
        'electricidad' => 'Practicante de Electricidad',
        'administracion' => 'Practicante de Administración',
        'planificacion_proyectos' => 'Practicante de Planificación y Proyectos',
    ];

    public function cargoPostulacion(): string
    {
        return $this->cargo?->name ?? self::CARGOS_POSTULACION[$this->applied_position] ?? 'Sin cargo indicado';
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(CargoPostulacion::class, 'applied_position', 'code');
    }

    public const ESTADOS = [
        'nuevo' => 'Nuevo',
        'entrevista' => 'Entrevista',
        'contratado' => 'Contratado',
        'rechazado' => 'Rechazado',
    ];

    protected $fillable = [
        'user_id', 'first_name', 'last_name', 'email', 'phone',
        'years_of_experience', 'skills', 'education_level', 'driver_license',
        'cv_file_path', 'status', 'applied_position',
        'cv_processing_status', 'cv_processing_error',
        'technical_skills', 'soft_skills', 'certifications',
        'experience_months', 'experience_source', 'work_experience',
        'cv_processing_progress', 'cv_processing_stage', 'cv_processing_attempt',
        'cv_processing_error_code', 'cv_processing_error_hint',
    ];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'technical_skills' => 'array',
            'soft_skills' => 'array',
            'certifications' => 'array',
            'years_of_experience' => 'integer',
            'experience_months' => 'integer',
            'work_experience' => 'array',
            'cv_processing_progress' => 'integer',
            'cv_processing_attempt' => 'integer',
            'driver_license' => 'boolean',
        ];
    }

    public function scopeBuscar(Builder $query, ?string $search): Builder
    {
        $search = trim((string) $search);

        if ($search === '') {
            return $query;
        }

        $driver = $query->getModel()->getConnection()->getDriverName();
        $isPostgres = $driver === 'pgsql';
        $operator = $isPostgres ? 'ILIKE' : 'LIKE';
        $pattern = '%'.$search.'%';
        $titleTerms = app(CvTitleNormalizer::class)->searchTerms($search);
        $positionSearch = Str::lower(Str::ascii($search));
        $positions = array_keys(array_filter(CargoPostulacion::opciones(),
            fn ($label) => str_contains(Str::lower(Str::ascii($label)), $positionSearch)));

        return $query->where(function (Builder $query) use ($driver, $isPostgres, $operator, $pattern, $titleTerms, $positions) {
            $query->where('first_name', $operator, $pattern)
                ->orWhere('last_name', $operator, $pattern);
            if ($positions) {
                $query->orWhereIn('applied_position', $positions);
            }
            foreach ($titleTerms as $term) {
                $query->orWhere('education_level', $operator, '%'.$term.'%');
                if ($isPostgres) {
                    $query->orWhereRaw('EXISTS (SELECT 1 FROM jsonb_array_elements(work_experience) AS employment(value) WHERE employment.value->>\'role\' ILIKE ?)', ['%'.$term.'%']);
                } elseif ($driver === 'sqlite') {
                    $query->orWhereRaw('EXISTS (SELECT 1 FROM json_each(work_experience) AS job WHERE json_extract(job.value, \'$.role\') LIKE ?)', ['%'.$term.'%']);
                } else {
                    $query->orWhereRaw('LOWER(CAST(JSON_EXTRACT(work_experience, \'$[*].role\') AS CHAR)) LIKE ?', [mb_strtolower('%'.$term.'%')]);
                }
            }

            foreach (['skills', 'technical_skills', 'soft_skills', 'certifications'] as $column) {
                if ($isPostgres) {
                    // Nombres de columna definidos por la aplicación, nunca por el usuario.
                    $query->orWhereRaw($column.'::text ILIKE ?', [$pattern]);
                } elseif ($driver === 'sqlite') {
                    // Lee los valores del array, decodificando los escapes Unicode del JSON.
                    $query->orWhereRaw('EXISTS (SELECT 1 FROM json_each('.$column.') AS skill WHERE LOWER(CAST(skill.value AS TEXT)) LIKE ?)', [mb_strtolower($pattern)]);
                } else {
                    // MySQL compara JSON como binario: convertir y normalizar explícitamente.
                    $query->orWhereRaw('LOWER(CAST('.$column.' AS CHAR)) LIKE ?', [mb_strtolower($pattern)]);
                }
            }
        });
    }

    public function scopeFiltrar(Builder $query, array $filters): Builder
    {
        $query->buscar($filters['search'] ?? null);
        if (($filters['applied_position'] ?? null) === 'sin_cargo') {
            $query->whereNull('applied_position');
        } elseif (isset($filters['applied_position'])) {
            $query->where('applied_position', $filters['applied_position']);
        }
        $driver = $query->getConnection()->getDriverName();
        foreach (['technical' => 'technical_skills', 'soft' => 'soft_skills', 'certification' => 'certifications'] as $key => $column) {
            // Cada término separado por coma es obligatorio dentro de su categoría.
            foreach (array_filter(array_map('trim', explode(',', $filters[$key] ?? '')), fn ($term) => $term !== '') as $term) {
                $pattern = '%'.mb_strtolower($term).'%';
                if ($driver === 'pgsql') {
                    $query->whereRaw($column.'::text ILIKE ?', [$pattern]);
                } elseif ($driver === 'sqlite') {
                    $query->whereRaw('EXISTS (SELECT 1 FROM json_each('.$column.') AS skill WHERE LOWER(CAST(skill.value AS TEXT)) LIKE ?)', [$pattern]);
                } else {
                    $query->whereRaw('LOWER(CAST('.$column.' AS CHAR)) LIKE ?', [$pattern]);
                }
            }
        }
        if (isset($filters['education'])) {
            $query->where(function (Builder $query) use ($filters, $driver) {
                foreach (app(CvTitleNormalizer::class)->searchTerms($filters['education']) as $term) {
                    $query->orWhere('education_level', $driver === 'pgsql' ? 'ILIKE' : 'LIKE', '%'.$term.'%');
                }
            });
        }
        foreach (['experience_min' => '>=', 'experience_max' => '<='] as $key => $operator) {
            if (isset($filters[$key])) {
                $query->whereRaw('COALESCE(experience_months, years_of_experience * 12) '.$operator.' ?', [(int) $filters[$key] * 12]);
            }
        }
        foreach (['status' => 'status', 'processing' => 'cv_processing_status'] as $key => $column) {
            if (isset($filters[$key])) {
                $query->where($column, $filters[$key]);
            }
        }
        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from'].' 00:00:00');
        }
        if (isset($filters['date_to'])) {
            $query->where('created_at', '<', CarbonImmutable::parse($filters['date_to'])->addDay()->startOfDay());
        }
        if (($filters['certifications_state'] ?? null) === 'unknown') {
            $query->whereNull('certifications');
        } elseif (isset($filters['certifications_state'])) {
            $query->whereNotNull('certifications')->whereJsonLength('certifications', $filters['certifications_state'] === 'yes' ? '>' : '=', 0);
        }

        return $query;
    }

    public function processingSnapshot(): array
    {
        $status = $this->cv_processing_status;
        $stage = $this->cv_processing_stage;
        $labels = ['queued' => 'En cola, esperando al procesador', 'extracting' => 'Leyendo el CV', 'recognizing' => 'Reconociendo el texto de la imagen con Gemini', 'analyzing' => 'Analizando el CV con Gemini', 'validating' => 'Validando habilidades y experiencia', 'saving' => 'Guardando el perfil', 'completed' => 'Extracción completada'];
        $errorStages = ['extracting' => 'Error al leer el archivo', 'recognizing' => 'Error al reconocer el texto del CV', 'analyzing' => 'Error al consultar Gemini', 'validating' => 'Error al validar los datos', 'saving' => 'Error al guardar el perfil'];

        return [
            'status' => $status,
            'stage' => $stage,
            'label' => match (true) {
                $status === 'completed' => 'Extracción completada',
                $status === 'failed' => 'Extracción detenida',
                $status === 'pending' && (bool) $this->cv_processing_error => 'Reintento automático programado',
                default => $labels[$stage] ?? 'Procesando CV',
            },
            'progress' => $status === 'completed' ? 100 : min(99, max(0, (int) $this->cv_processing_progress)),
            'attempt' => (int) $this->cv_processing_attempt,
            'error' => $status === 'completed' ? null : $this->cv_processing_error,
            'error_code' => $this->cv_processing_error_code,
            'error_title' => $errorStages[$stage] ?? 'Error de extracción',
            'hint' => $this->cv_processing_error_hint ?: 'Reintenta la extracción o abre el CV original para revisar su contenido.',
        ];
    }

    public function necesitaClasificacion(): bool
    {
        return $this->technical_skills === null || $this->soft_skills === null || $this->certifications === null;
    }

    public function necesitaCalculoExperiencia(): bool
    {
        return $this->work_experience === null;
    }

    public function necesitaRevisionFormacion(): bool
    {
        return app(CvEducationResolver::class)->isGeneric($this->education_level);
    }

    public function formacionNormalizada(): ?string
    {
        return app(CvTitleNormalizer::class)->education($this->education_level);
    }

    public function cargoNormalizado(?string $role): ?string
    {
        return app(CvTitleNormalizer::class)->role($role);
    }

    public function experienciaTexto(): string
    {
        $months = $this->experience_months ?? ($this->years_of_experience !== null ? $this->years_of_experience * 12 : null);
        if ($months === null) {
            return 'Experiencia no informada';
        }
        $years = intdiv($months, 12);
        $remainder = $months % 12;
        $parts = [];
        if ($years) {
            $parts[] = $years.' '.($years === 1 ? 'año' : 'años');
        }
        if ($remainder || ! $years) {
            $parts[] = $remainder.' '.($remainder === 1 ? 'mes' : 'meses');
        }

        return implode(' y ', $parts);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
