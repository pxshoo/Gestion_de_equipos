<?php

namespace Tests\Unit;

use App\Services\CvEducationResolver;
use App\Services\CvTitleNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CvEducationResolverTest extends TestCase
{
    public static function documents(): array
    {
        return [
            ['Ingeniería', "EDUCACIÓN\nIngenieria en Informatica (Titulado)\nUniversidad Ejemplo\n2023-2025\nAnalista Programador (Titulado)\n2020-2022", 'Ingeniería en Informática (Titulado)'],
            ['Técnico de Nivel Superior', "FORMACIÓN ACADÉMICA\nInstituto Ejemplo 2025\nTÉCNICO DE NIVEL SUPERIOR DE TÉCNICO EN ELECTRICIDAD (Cursando)\nENSEÑANZA MEDIA\nEducación media", 'Técnico de Nivel Superior en Electricidad (Cursando)'],
            ['Ingeniería', "EDUCACIÓN                           pedidos, ventas y procesos\nIngenieria en Informatica (Titulado)    Gestión de bases de datos\nUniversidad Ejemplo                    Diseño de aplicaciones\nAnalista Programador (Titulado)        Soporte técnico", 'Ingeniería en Informática (Titulado)'],
            ['Universitaria', "EDUCACIÓN                    EXPERIENCIA LABORAL\nAnalista Programador          Ingeniero Eléctrico\nInstituto Ejemplo             Empresa Ejemplo", 'Analista Programador'],
            ['Ingeniería', "EXPERIENCIA LABORAL\nIngeniero Eléctrico\nHABILIDADES\nPython, SQL", 'Ingeniería'],
            ['Ingeniería', "Buscamos Ingeniero en Informática para nuestra empresa.\nRequisitos de la oferta: Ingeniería en Informática.", 'Ingeniería'],
            ['Ingeniería', "EDUCACIÓN\nIngeniería\nHABILIDADES\nElectricidad, programación", 'Ingeniería'],
            ['Ingeniería Eléctrica (Estudiante)', "EDUCACIÓN\nIngeniería en Informática (Titulado)", 'Ingeniería Eléctrica (Estudiante)'],
            [null, "FORMACIÓN ACADÉMICA\nIngeniería Eléctrica\n(Cursando)", 'Ingeniería Eléctrica (Cursando)'],
            ['Universitaria', "EDUCACIÓN\nUniversidad Ejemplo\nHABILIDADES\nIngeniería en Informática", 'Universitaria'],
            [null, 'No se declara formación.', null],
        ];
    }

    #[DataProvider('documents')]
    public function test_recovers_only_explicit_academic_titles(?string $value, string $text, ?string $expected): void
    {
        $normalizer = new CvTitleNormalizer((require __DIR__.'/../../config/rrhh.php')['title_catalog']);
        $this->assertSame($expected, (new CvEducationResolver($normalizer))->resolve($value, $text));
    }
}
