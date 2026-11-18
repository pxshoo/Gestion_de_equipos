<?php

namespace App\Services;

use Carbon\CarbonImmutable;

class CvExperienceCalculator
{
    /** Calcula la unión de intervalos mensuales, sin duplicar trabajos simultáneos. */
    public function calculate(array $jobs, ?int $declaredMonths = null, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::now();
        $limit = $today->year * 12 + $today->month;
        $intervals = [];
        $incomplete = false;

        foreach ($jobs as $job) {
            $start = $this->monthIndex($job['start_date'] ?? null);
            $ongoing = (bool) ($job['is_current'] ?? false);
            $endDate = $job['end_date'] ?? null;
            $end = $ongoing ? $limit : $this->monthIndex($endDate);
            // Los meses de fin se incluyen; un año de fin sin mes es un límite anual.
            if (! $ongoing && $end !== null && strlen($endDate) === 7) {
                $end++;
            }
            if ($start === null || $end === null || $start >= min($end, $limit)) {
                $incomplete = true;

                continue;
            }
            $intervals[] = [$start, min($end, $limit)];
        }

        if ($intervals === []) {
            return ['experience_months' => $declaredMonths, 'experience_source' => $declaredMonths !== null ? 'declared' : null];
        }

        usort($intervals, fn ($a, $b) => $a[0] <=> $b[0]);
        $months = 0;
        [$start, $end] = array_shift($intervals);
        foreach ($intervals as [$nextStart, $nextEnd]) {
            if ($nextStart <= $end) {
                $end = max($end, $nextEnd);
            } else {
                $months += $end - $start;
                [$start, $end] = [$nextStart, $nextEnd];
            }
        }
        $months += $end - $start;

        return ['experience_months' => $months, 'experience_source' => $incomplete ? 'dates_partial' : 'dates'];
    }

    private function monthIndex(?string $date): ?int
    {
        if ($date === null || ! preg_match('/^(19\d{2}|20\d{2})(?:-(0[1-9]|1[0-2]))?$/D', $date, $matches)) {
            return null;
        }

        return (int) $matches[1] * 12 + (isset($matches[2]) ? (int) $matches[2] - 1 : 0);
    }
}
