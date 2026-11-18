<?php

namespace App\Services;

use Illuminate\Support\Str;

class CvEducationResolver
{
    public function __construct(private CvTitleNormalizer $normalizer) {}

    public function isGeneric(?string $value): bool
    {
        return in_array($this->key($value ?? ''), [
            '', 'ingenieria', 'ingeniero', 'ingeniera', 'universitaria', 'universitario',
            'educacion superior', 'educacion universitaria', 'profesional', 'tecnico', 'tecnica',
            'tecnico superior', 'tecnico de nivel superior', 'tecnico de nivel medio',
        ], true);
    }

    /** Recupera una carrera explícita de la sección académica, nunca de habilidades o empleos. */
    public function resolve(?string $value, string $text): ?string
    {
        if (! $this->isGeneric($value)) {
            return $value;
        }

        $active = false;
        $columnMin = 0;
        $columnMax = PHP_INT_MAX;
        $candidates = [];
        foreach (preg_split('/\R/u', $text) as $lineNumber => $line) {
            $chunks = preg_split('/[ \t]{3,}/u', $line, -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_OFFSET_CAPTURE);
            foreach ($chunks as $index => [$chunk, $offset]) {
                $key = $this->key($chunk);
                if (in_array($key, ['educacion', 'formacion academica', 'estudios', 'estudios superiores', 'antecedentes academicos', 'formacion profesional'], true)) {
                    $active = true;
                    // Si hay otra columna en la fila del encabezado, conserva sus límites.
                    $columnMin = $index > 0 ? (int) (($chunks[$index - 1][1] + strlen($chunks[$index - 1][0]) + $offset) / 2) : 0;
                    $columnMax = isset($chunks[$index + 1]) ? (int) (($offset + strlen($chunk) + $chunks[$index + 1][1]) / 2) : PHP_INT_MAX;

                    continue;
                }
                if (! $active || $offset < $columnMin || $offset >= $columnMax || ($columnMin === 0 && $index > 0)) {
                    continue;
                }
                if (in_array($key, ['habilidades', 'idiomas', 'experiencia', 'experiencia laboral', 'experiencia profesional', 'certificaciones', 'certificados y cursos', 'cursos', 'informacion adicional', 'datos de interes', 'referencias', 'ensenanza media'], true)) {
                    $active = false;

                    continue;
                }

                $title = trim($chunk);
                $last = array_key_last($candidates);
                if (in_array($key, ['estudiante', 'cursando', 'egresado', 'egresada', 'titulado', 'titulada', 'incompleto', 'incompleta'], true)
                    && $last !== null && $lineNumber - $candidates[$last]['line'] <= 2 && ! str_contains($candidates[$last]['title'], '(')) {
                    $candidates[$last]['title'] .= ' ('.trim($title, ' ()').')';

                    continue;
                }
                $title = preg_replace('/^(?:carrera|t[ií]tulo(?: profesional)?)\s*:\s*/iu', '', $title);
                if ((! preg_match('/^(?:Ingenier[ií]a|Ingenier[oa]|T[eé]cnic[oa]|Licenciatura|Licenciad[oa]|Mag[ií]ster|M[aá]ster|Doctorado)\b\s+\S/iu', $title)
                    && ! preg_match('/^Analista\s+Programador\b/iu', $title))
                    || $this->isGeneric($title) || mb_strlen($title) > 255) {
                    continue;
                }
                $candidates[] = ['title' => $title, 'score' => $this->score($title), 'line' => $lineNumber];
            }
        }
        if ($candidates === []) {
            return $value;
        }
        // El orden original desempata; el estado académico se conserva, no se infiere titulación.
        usort($candidates, fn ($a, $b) => $b['score'] <=> $a['score']);

        return $this->normalizer->education($candidates[0]['title']);
    }

    private function key(string $value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($value))));
    }

    private function score(string $value): int
    {
        $key = $this->key($value);

        return match (true) {
            str_starts_with($key, 'doctorado') => 6,
            str_starts_with($key, 'magister'), str_starts_with($key, 'master') => 5,
            str_starts_with($key, 'ingenier'), str_starts_with($key, 'licenci') => 4,
            str_contains($key, 'nivel superior'), str_starts_with($key, 'analista programador') => 3,
            default => 2,
        };
    }
}
