<?php

namespace App\Services;

use App\Exceptions\CvExtractionValidationException;
use Illuminate\Support\Str;

class CvEmploymentEvidence
{
    /** Conserva una cita del PDF, incluso cuando sus columnas se leen en otro orden. */
    public function verify(array $jobs, string $text, ?string $readingOrderText = null): array
    {
        $documents = [['text' => $text, 'tokens' => $this->tokens($text)]];
        if ($readingOrderText !== null && $readingOrderText !== $text) {
            $documents[] = ['text' => $readingOrderText, 'tokens' => $this->tokens($readingOrderText)];
        }

        $issues = [];
        foreach ($jobs as $index => &$job) {
            $quote = $this->tokens($job['source']);
            $evidence = null;
            $jobIssues = [['field' => 'source', 'rule' => 'quote_not_found']];
            foreach ($documents as $document) {
                $span = $this->findSpan($document['tokens'], $quote);
                if ($span !== null) {
                    $fragment = substr($document['text'], $span[0], $span[1] - $span[0]);
                    $jobIssues = $this->jobIssues($job, $fragment);
                    if ($jobIssues === []) {
                        $evidence = $fragment;
                        break;
                    }
                }
            }

            if ($evidence === null) {
                foreach ($jobIssues as $issue) {
                    $issues[] = ['field' => 'work_experience.'.$index.'.'.$issue['field'], 'rule' => $issue['rule']];
                }

                continue;
            }

            // La evidencia almacenada siempre procede del documento, no de una paráfrasis.
            $job['source'] = $evidence;
        }
        unset($job);

        if ($issues !== []) {
            throw new CvExtractionValidationException(
                'No se pudo vincular un empleo con el texto del CV.',
                'employment_evidence',
                'La cita laboral no coincide con el cargo, empresa o fechas del texto extraído del PDF. Reintenta o contrasta las fechas en el CV original.',
                $issues,
            );
        }

        return $jobs;
    }

    private function tokens(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}\p{M}]+/u', $text, $matches, PREG_OFFSET_CAPTURE);

        return array_map(fn ($match) => [
            'word' => Str::lower(Str::ascii($match[0])),
            'start' => $match[1],
            'end' => $match[1] + strlen($match[0]),
        ], $matches[0]);
    }

    /** Busca todas las palabras de la cita en una misma zona, con un margen de ocho palabras. */
    private function findSpan(array $document, array $quote): ?array
    {
        if ($quote === []) {
            return null;
        }

        // Prefiere la cita en su orden original, especialmente si las fechas se repiten.
        $documentWords = implode(' ', array_column($document, 'word'));
        $quoteWords = implode(' ', array_column($quote, 'word'));
        $offset = strpos(' '.$documentWords.' ', ' '.$quoteWords.' ');
        if ($offset !== false) {
            $first = substr_count(substr($documentWords, 0, $offset), ' ');

            return [$document[$first]['start'], $document[$first + count($quote) - 1]['end']];
        }

        $needed = array_count_values(array_column($quote, 'word'));
        $seen = [];
        $missing = count($quote);
        $left = 0;
        $best = null;
        $bestLength = count($quote) + 9;

        foreach ($document as $right => $token) {
            $word = $token['word'];
            $seen[$word] = ($seen[$word] ?? 0) + 1;
            if ($seen[$word] <= ($needed[$word] ?? 0)) {
                $missing--;
            }

            while ($missing === 0) {
                $length = $right - $left + 1;
                if ($length < $bestLength) {
                    $best = [$document[$left]['start'], $token['end']];
                    $bestLength = $length;
                }
                $removed = $document[$left++]['word'];
                $seen[$removed]--;
                if ($seen[$removed] < ($needed[$removed] ?? 0)) {
                    $missing++;
                }
            }
        }

        return $best;
    }

    private function jobIssues(array $job, string $evidence): array
    {
        $issues = [];
        $words = ' '.implode(' ', array_column($this->tokens($evidence), 'word')).' ';
        $identities = array_filter([$job['role'], $job['employer']], fn ($value) => is_string($value) && trim($value) !== '');
        $identityFound = false;
        foreach ($identities as $identity) {
            $phrase = implode(' ', array_column($this->tokens($identity), 'word'));
            $identityFound = $identityFound || ($phrase !== '' && str_contains($words, ' '.$phrase.' '));
        }

        if (! $identityFound) {
            $issues[] = ['field' => 'source', 'rule' => 'identity_not_in_quote'];
        }

        foreach (['start_date', 'end_date'] as $field) {
            if ($job[$field] !== null && ! $this->supportsDate($job[$field], $words)) {
                $issues[] = ['field' => $field, 'rule' => 'date_not_in_quote'];
            }
        }

        if ($job['is_current'] && preg_match('/\b(actual|actualidad|actualmente|presente|present|current|currently|today|hoy|now|vigente|a la fecha|en curso)\b/', $words) !== 1) {
            $issues[] = ['field' => 'is_current', 'rule' => 'current_marker_not_in_quote'];
        }

        return $issues;
    }

    private function supportsDate(string $date, string $words): bool
    {
        [$year, $month] = array_pad(explode('-', $date), 2, null);
        if ($month === null) {
            return str_contains($words, ' '.$year.' ');
        }

        $months = [
            1 => 'ene|enero|jan|january', 2 => 'feb|febrero|february',
            3 => 'mar|marzo|march', 4 => 'abr|abril|apr|april',
            5 => 'may|mayo', 6 => 'jun|junio|june', 7 => 'jul|julio|july',
            8 => 'ago|agosto|aug|august', 9 => 'sep|sept|set|septiembre|setiembre|september',
            10 => 'oct|octubre|october', 11 => 'nov|noviembre|november',
            12 => 'dic|diciembre|dec|december',
        ];
        $number = (int) $month;
        $pattern = '(?:'.$months[$number].'|'.$month.'|'.$number.')';

        if (preg_match('/\b(?:'.$pattern.' (?:de |del )?'.$year.'|'.$year.' '.$pattern.')\b/', $words) === 1) {
            return true;
        }

        // «Ene-Mar 2026» comparte el año entre ambos meses. Solo acepta nombres:
        // «01/03/2026» es una fecha con día, no evidencia de enero de 2026.
        $namedMonths = implode('|', $months);

        return preg_match('/\b(?:'.$months[$number].') (?:a |al |hasta |to |through )?(?:'.$namedMonths.') (?:de |del )?'.$year.'\b/', $words) === 1;
    }
}
