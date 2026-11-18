<?php

namespace App\Services;

use Illuminate\Support\Str;

class CvTitleNormalizer
{
    private array $catalog;

    public function __construct(?array $catalog = null)
    {
        $this->catalog = $catalog ?? config('rrhh.title_catalog', []);
    }

    public function education(?string $value): ?string
    {
        return $this->normalize($value, 'education');
    }

    public function role(?string $value): ?string
    {
        return $this->normalize($value, 'role');
    }

    /** Expande únicamente consultas que coinciden con una equivalencia completa. */
    public function searchTerms(string $value): array
    {
        $family = $this->family($value);
        if ($family === null) {
            return [$value];
        }

        $terms = [$value];
        foreach ([$family['education'], $family['role'], ...$family['aliases']] as $alias) {
            // PostgreSQL ILIKE no elimina tildes; SQLite distingue su capitalización.
            foreach ([$alias, Str::ascii($alias)] as $variant) {
                $terms[] = mb_strtolower($variant);
                $terms[] = mb_strtoupper($variant);
            }
        }

        return array_values(array_unique($terms));
    }

    private function normalize(?string $value, string $context): ?string
    {
        if ($value === null || trim($value) === '') {
            return $value;
        }

        $base = trim($value);
        $suffix = '';
        // Conserva literalmente el estado académico, la especialidad y otras aclaraciones.
        if (preg_match('/^(.*?)\s*(\([^()]*\))$/u', $base, $match)) {
            $base = trim($match[1]);
            $suffix = ' '.$match[2];
        }

        $status = null;
        if (preg_match('/^(Estudiante|Egresad[oa]|Titulad[oa])\s+(?:de|en)\s+(.+)$/iu', $base, $match)) {
            $status = mb_convert_case($match[1], MB_CASE_TITLE, 'UTF-8');
            $base = $match[2];
        }

        $family = $this->family($base);
        if ($family === null) {
            return $value;
        }

        if ($status !== null) {
            return $context === 'education'
                ? $family['education'].' ('.$status.')'.$suffix
                : $status.' de '.$family['education'].$suffix;
        }

        return $family[$context].$suffix;
    }

    private function family(string $value): ?array
    {
        $key = $this->key($value);
        foreach ($this->catalog as $family) {
            foreach ([$family['education'], $family['role'], ...$family['aliases']] as $alias) {
                if ($key === $this->key($alias)) {
                    return $family;
                }
            }
        }

        return null;
    }

    private function key(string $value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($value))));
    }
}
