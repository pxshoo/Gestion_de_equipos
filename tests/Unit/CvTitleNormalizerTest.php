<?php

namespace Tests\Unit;

use App\Services\CvTitleNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CvTitleNormalizerTest extends TestCase
{
    private function normalizer(): CvTitleNormalizer
    {
        return new CvTitleNormalizer((require __DIR__.'/../../config/rrhh.php')['title_catalog']);
    }

    public static function titles(): array
    {
        return [
            ['ing informatico', 'Ingeniería en Informática', 'Ingeniero en Informática'],
            ['ING. INFORMÁTICO', 'Ingeniería en Informática', 'Ingeniero en Informática'],
            ['ingeniero informatico', 'Ingeniería en Informática', 'Ingeniero en Informática'],
            ['ingenieria en informatica', 'Ingeniería en Informática', 'Ingeniero en Informática'],
            ['Ingeniera informática', 'Ingeniería en Informática', 'Ingeniero en Informática'],
            ["  Ing.   en\tInformática  ", 'Ingeniería en Informática', 'Ingeniero en Informática'],
            ['Ing informático (Estudiante)', 'Ingeniería en Informática (Estudiante)', 'Ingeniero en Informática (Estudiante)'],
            ['Ingeniería informática (Egresado)', 'Ingeniería en Informática (Egresado)', 'Ingeniero en Informática (Egresado)'],
            ['Estudiante de ing informatico', 'Ingeniería en Informática (Estudiante)', 'Estudiante de Ingeniería en Informática'],
            ['Egresada de Ingeniería Informática', 'Ingeniería en Informática (Egresada)', 'Egresada de Ingeniería en Informática'],
            ['Ing eléctrico (Estudiante)', 'Ingeniería Eléctrica (Estudiante)', 'Ingeniero Eléctrico (Estudiante)'],
            ['Ing. civil industrial', 'Ingeniería Civil Industrial', 'Ingeniero Civil Industrial'],
            ['Téc. en informática', 'Técnico en Informática', 'Técnico en Informática'],
            ['Técnico de Nivel Superior en Electricidad Industrial', 'Técnico de Nivel Superior en Electricidad Industrial', 'Técnico de Nivel Superior en Electricidad Industrial'],
            ['Ingeniero / Proyectista Eléctrico', 'Ingeniero / Proyectista Eléctrico', 'Ingeniero / Proyectista Eléctrico'],
            ['Ing', 'Ing', 'Ing'],
            ['Ingeniería', 'Ingeniería', 'Ingeniería'],
            ['Universitaria', 'Universitaria', 'Universitaria'],
            ['Ingeniero informático senior', 'Ingeniero informático senior', 'Ingeniero informático senior'],
            [null, null, null],
        ];
    }

    #[DataProvider('titles')]
    public function test_preserves_context_and_qualifications(?string $input, ?string $education, ?string $role): void
    {
        $normalizer = $this->normalizer();
        $this->assertSame($education, $normalizer->education($input));
        $this->assertSame($role, $normalizer->role($input));
        $this->assertSame($education, $normalizer->education($education));
        $this->assertSame($role, $normalizer->role($role));
    }

    public function test_catalog_does_not_merge_civil_engineering_technicians_or_partial_queries(): void
    {
        $normalizer = $this->normalizer();
        $terms = $normalizer->searchTerms('Ingeniero en Informática');
        $this->assertContains('ing. informatico', $terms);
        $this->assertContains('INGENIERÍA EN INFORMÁTICA', $terms);
        $this->assertNotContains('ingeniero civil en informatica', $terms);
        $this->assertNotContains('tecnico en informatica', $terms);
        $this->assertSame(['informática'], $normalizer->searchTerms('informática'));
        $this->assertSame(['Ingeniería en Informática (Estudiante)'], $normalizer->searchTerms('Ingeniería en Informática (Estudiante)'));
    }
}
