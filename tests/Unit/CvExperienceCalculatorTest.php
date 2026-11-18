<?php

namespace Tests\Unit;

use App\Services\CvExperienceCalculator;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CvExperienceCalculatorTest extends TestCase
{
    public static function periods(): array
    {
        $period = fn ($from, $to, $current = false) => ['start_date' => $from, 'end_date' => $to, 'is_current' => $current];

        return [
            'solo años: 2020 a 2025 son cinco años' => [[$period('2020', '2025')], null, 60, 'dates'],
            'enero a marzo incluye los tres meses' => [[$period('2025-01', '2025-03')], null, 3, 'dates'],
            'suma años y meses de distintos empleos' => [[$period('2020', '2025'), $period('2025-01', '2025-03')], null, 63, 'dates'],
            'solapamientos y empleos duplicados no duplican meses' => [[$period('2024-01', '2024-12'), $period('2024-06', '2025-03'), $period('2024-01', '2024-12')], null, 15, 'dates'],
            'intervalos fuera de orden y huecos' => [[$period('2025-03', '2025-03'), $period('2025-01', '2025-01')], null, 2, 'dates'],
            'trabajo actual incluye mes de referencia' => [[$period('2026-09', null, true)], null, 3, 'dates'],
            'fecha final futura se limita al presente' => [[$period('2026-09', '2027-12')], null, 3, 'dates'],
            'fecha final ausente no equivale a trabajo actual' => [[$period('2025-01', null)], null, null, null],
            'mes inválido no se normaliza silenciosamente' => [[$period('2025-13', '2026-01')], null, null, null],
            'rango invertido no suma experiencia' => [[$period('2025-08', '2025-03')], null, null, null],
            'mismo año sin meses no equivale a cero meses confirmados' => [[$period('2026', '2026')], null, null, null],
            'empleo futuro no cuenta' => [[$period('2027-01', '2027-03')], null, null, null],
            'declaración explícita sin períodos' => [[], 63, 63, 'declared'],
            'no suma declaración a períodos' => [[$period('2025-01', '2025-03')], 63, 3, 'dates'],
            'marca cálculo parcial si falta fecha en otro empleo' => [[$period('2025-01', '2025-03'), $period(null, null)], null, 3, 'dates_partial'],
            'cero explícito se conserva' => [[], 0, 0, 'declared'],
            'ausencia de datos no equivale a cero' => [[], null, null, null],
        ];
    }

    #[DataProvider('periods')]
    public function test_months_are_calculated_without_double_counting(array $jobs, ?int $declared, ?int $months, ?string $source): void
    {
        $result = (new CvExperienceCalculator)->calculate($jobs, $declared, CarbonImmutable::parse('2026-11-13'));
        $this->assertSame(['experience_months' => $months, 'experience_source' => $source], $result);
    }
}
