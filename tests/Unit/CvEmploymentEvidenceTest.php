<?php

namespace Tests\Unit;

use App\Exceptions\CvExtractionValidationException;
use App\Exceptions\CvProcessingException;
use App\Services\CvEmploymentEvidence;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CvEmploymentEvidenceTest extends TestCase
{
    private function job(array $overrides = []): array
    {
        return array_merge([
            'role' => 'Analista Comercial', 'employer' => 'Empresa Ejemplo',
            'start_date' => '2016-04', 'end_date' => null, 'is_current' => true,
            'source' => 'Analista Comercial Empresa Ejemplo Abr 2016 – Actual',
        ], $overrides);
    }

    public function test_reports_all_failed_job_fields_without_including_private_values(): void
    {
        $source = 'Analista Comercial Empresa Ejemplo Abr 2016';
        $jobs = [
            $this->job(['source' => $source, 'start_date' => '2015-04']),
            $this->job(['source' => 'Cita inventada']),
        ];
        try {
            (new CvEmploymentEvidence)->verify($jobs, $source);
            $this->fail('Las incidencias de ambos empleos deben notificarse.');
        } catch (CvExtractionValidationException $error) {
            $this->assertSame([
                ['field' => 'work_experience.0.start_date', 'rule' => 'date_not_in_quote'],
                ['field' => 'work_experience.0.is_current', 'rule' => 'current_marker_not_in_quote'],
                ['field' => 'work_experience.1.source', 'rule' => 'quote_not_found'],
            ], $error->issues);
            $this->assertStringNotContainsString('Empresa Ejemplo', json_encode($error->issues));
        }
    }

    public function test_matches_pdf_columns_without_rewriting_the_stored_evidence(): void
    {
        $quote = "Analista Comercial                   Abr 2016 – Actual\nEMPRESA EJEMPLO";
        $text = "EXPERIENCIA LABORAL\n\n".$quote."\nResponsable de informes.\nFORMACIÓN ACADÉMICA\n2019 – 2025";

        $result = (new CvEmploymentEvidence)->verify([$this->job()], $text);

        $this->assertSame($quote, $result[0]['source']);
        $this->assertSame('2016-04', $result[0]['start_date']);
    }

    public function test_supports_unicode_accents_punctuation_and_non_breaking_spaces(): void
    {
        $text = "PRÁCTICA PROFESIONAL ÁREA ELÉCTRICA\u{00A0}\u{00A0}Oct. 2026 – Actual\nINGENIERÍA ELÉCTRICA EJEMPLO";
        $job = $this->job([
            'role' => 'Ingeniero / Proyectista Eléctrico',
            'employer' => 'Ingeniería Eléctrica Ejemplo',
            'start_date' => '2026-10',
            'source' => 'Practica profesional area electrica Ingenieria electrica ejemplo Oct 2026 - Actual',
        ]);

        $this->assertSame($text, (new CvEmploymentEvidence)->verify([$job], $text)[0]['source']);
    }

    public function test_keeps_exact_quotes_and_undated_jobs(): void
    {
        $job = $this->job(['start_date' => null, 'is_current' => false, 'source' => 'Analista Comercial, Empresa Ejemplo']);
        $this->assertSame([$job], (new CvEmploymentEvidence)->verify([$job], $job['source']));
        $this->assertSame([], (new CvEmploymentEvidence)->verify([], 'Sin experiencia.'));
    }

    public static function currentMarkers(): array
    {
        return [['Actual'], ['Actualidad'], ['Actualmente'], ['ACTUALMENTE'], ['Presente'], ['Current'], ['Currently'], ['A la fecha'], ['En curso']];
    }

    #[DataProvider('currentMarkers')]
    public function test_accepts_explicit_current_job_markers_without_altering_the_quote(string $marker): void
    {
        $source = 'Jul. 2020 - '.$marker.' Analista Comercial Empresa Ejemplo';
        $job = $this->job(['source' => $source, 'start_date' => '2020-07']);

        $this->assertSame([$job], (new CvEmploymentEvidence)->verify([$job], $source));
    }

    public function test_does_not_confuse_actualizaciones_with_an_explicit_current_job(): void
    {
        $source = 'Analista Comercial Empresa Ejemplo Jul. 2020. Actualizaciones de sistemas';
        $job = $this->job(['source' => $source, 'start_date' => '2020-07']);
        $this->expectException(CvProcessingException::class);

        (new CvEmploymentEvidence)->verify([$job], $source);
    }

    public function test_preserves_two_periods_and_repeated_years_in_a_quote(): void
    {
        $jobs = [
            $this->job(['role' => 'Analista', 'employer' => null, 'start_date' => '2020', 'end_date' => '2025', 'is_current' => false, 'source' => 'Analista 2020-2025']),
            $this->job(['role' => 'Soporte', 'employer' => null, 'start_date' => '2025-01', 'end_date' => '2025-03', 'is_current' => false, 'source' => 'Soporte enero 2025 a marzo 2025']),
        ];
        $this->assertSame($jobs, (new CvEmploymentEvidence)->verify($jobs, 'Ana. Analista 2020-2025. Soporte enero 2025 a marzo 2025. Python, SQL. Empatía.'));
    }

    public function test_interleaved_columns_can_be_verified_in_reading_order_without_widening_the_search(): void
    {
        $job = $this->job(['role' => 'Ayudante', 'employer' => 'Empresa Ejemplo', 'start_date' => '2021-02', 'end_date' => '2021-04', 'is_current' => false, 'source' => 'Ayudante Empresa Ejemplo feb. 2021 – abr. 2021']);
        $layout = "Información de contacto             Ayudante\n".str_repeat('Dato de otra columna ', 8)."Empresa Ejemplo\nOtro dato de la izquierda           feb. 2021 – abr. 2021";
        $quote = "Ayudante\nEmpresa Ejemplo\nfeb. 2021 – abr. 2021";
        $ordered = "Información de contacto\n".str_repeat('Dato de otra columna ', 8)."\nEXPERIENCIA LABORAL\n".$quote;

        $this->assertSame($quote, (new CvEmploymentEvidence)->verify([$job], $layout, $ordered)[0]['source']);
        $this->expectException(CvProcessingException::class);
        (new CvEmploymentEvidence)->verify([$job], $layout);
    }

    public function test_a_second_pdf_reading_does_not_allow_an_invented_date(): void
    {
        $job = $this->job(['start_date' => '2015-04']);
        $this->expectException(CvProcessingException::class);
        (new CvEmploymentEvidence)->verify([$job], 'EXPERIENCIA EN COLUMNAS', "Analista Comercial\nEmpresa Ejemplo\nAbr 2016 Actual");
    }

    public static function dates(): array
    {
        return [
            ['Abr. 2016', '2016-04'], ['abril de 2016', '2016-04'],
            ['April 2016', '2016-04'], ['04/2016', '2016-04'],
            ['01/04/2016', '2016-04'], ['2016-04-01', '2016-04'],
            ['2016', '2016'],
        ];
    }

    #[DataProvider('dates')]
    public function test_verifies_normalized_dates_against_the_original_month_and_year(string $raw, string $date): void
    {
        $source = 'Analista Comercial Empresa Ejemplo '.$raw.' a la fecha';
        $job = $this->job(['source' => $source, 'start_date' => $date]);
        $this->assertSame($source, (new CvEmploymentEvidence)->verify([$job], $source)[0]['source']);
    }

    public static function ungroundedJobs(): array
    {
        return [
            'invented quotation' => ['CV sin ese empleo.', []],
            'invented role and employer' => ['Analista Comercial Empresa Ejemplo Abr 2016 Actual', ['role' => 'Astronauta', 'employer' => 'Empresa Inventada']],
            'wrong month' => ['Analista Comercial Empresa Ejemplo Abr 2016 Actual', ['start_date' => '2016-05']],
            'wrong year' => ['Analista Comercial Empresa Ejemplo Abr 2016 Actual', ['start_date' => '2015-04']],
            'invented end date' => ['Analista Comercial Empresa Ejemplo Abr 2016 Actual', ['end_date' => '2025-03']],
            'invented current job' => ['Analista Comercial Empresa Ejemplo Abr 2016', ['source' => 'Analista Comercial Empresa Ejemplo Abr 2016']],
            'words scattered through unrelated sections' => ["Analista Comercial Abr 2016 Actual\n".str_repeat('Texto ajeno ', 30).'Empresa Ejemplo', []],
            'partial word match' => ['Analistas Comerciales Empresa Ejemplos Abr 2016 Actual', []],
            'empty punctuation citation' => ['Analista Comercial Abr 2016 Actual', ['source' => '...']],
        ];
    }

    public static function sharedYearRanges(): array
    {
        return [
            ['Ene-Mar 2026', '2026-01', '2026-03'],
            ['enero a marzo de 2026', '2026-01', '2026-03'],
            ['Jan–Mar 2026', '2026-01', '2026-03'],
            ['Sep-Nov 2025', '2025-09', '2025-11'],
            ['septiembre hasta noviembre del 2025', '2025-09', '2025-11'],
        ];
    }

    #[DataProvider('sharedYearRanges')]
    public function test_verifies_month_ranges_with_a_shared_year(string $dates, string $start, string $end): void
    {
        $source = 'Analista Comercial Empresa Ejemplo '.$dates;
        $job = $this->job(['source' => $source, 'start_date' => $start, 'end_date' => $end, 'is_current' => false]);

        $this->assertSame([$job], (new CvEmploymentEvidence)->verify([$job], $source));
    }

    public function test_shared_year_does_not_authorize_an_unmentioned_month(): void
    {
        $source = 'Analista Comercial Empresa Ejemplo Ene-Mar 2026';
        $job = $this->job(['source' => $source, 'start_date' => '2026-02', 'end_date' => '2026-03', 'is_current' => false]);
        $this->expectException(CvProcessingException::class);

        (new CvEmploymentEvidence)->verify([$job], $source);
    }

    public function test_numeric_day_is_not_misinterpreted_as_a_shared_year_month(): void
    {
        $source = 'Analista Comercial Empresa Ejemplo 01/03/2026';
        $job = $this->job(['source' => $source, 'start_date' => '2026-01', 'end_date' => '2026-03', 'is_current' => false]);
        $this->expectException(CvProcessingException::class);

        (new CvEmploymentEvidence)->verify([$job], $source);
    }

    #[DataProvider('ungroundedJobs')]
    public function test_rejects_invented_data_and_evidence_taken_from_distant_sections(string $text, array $overrides): void
    {
        $this->expectException(CvProcessingException::class);
        $this->expectExceptionMessage('No se pudo vincular un empleo con el texto del CV.');
        (new CvEmploymentEvidence)->verify([$this->job($overrides)], $text);
    }
}
