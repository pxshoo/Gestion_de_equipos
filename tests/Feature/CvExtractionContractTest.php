<?php

namespace Tests\Feature;

use App\Exceptions\CvProcessingException;
use App\Services\GeminiCvService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CvExtractionContractTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'test-model']);
        CarbonImmutable::setTestNow('2026-11-16');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private static function examples(): array
    {
        return json_decode(file_get_contents(dirname(__DIR__, 2).'/resources/prompts/rrhh/cv-extraction-examples.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    private function respond(array $response): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode($response)]]]]],
        ])]);
    }

    public static function extractionExamples(): array
    {
        $examples = self::examples();

        return [
            'años y meses con año compartido' => [$examples[0], 63, 'dates'],
            'datos ausentes y experiencia declarada sin fechas' => [$examples[1], 6, 'declared'],
            'columnas, empleos simultáneos e instrucciones maliciosas' => [$examples[2], 3, 'dates'],
        ];
    }

    #[DataProvider('extractionExamples')]
    public function test_prompt_examples_pass_real_validation_and_experience_calculation(array $example, int $months, string $source): void
    {
        $this->respond($example['response']);

        $result = app(GeminiCvService::class)->procesarCv($example['cv']);

        foreach ($example['response'] as $field => $value) {
            if (! in_array($field, ['years_of_experience', 'declared_experience_months'], true)) {
                $this->assertSame($value, $result[$field], $field);
            }
        }
        $this->assertSame($months, $result['experience_months']);
        $this->assertSame(intdiv($months, 12), $result['years_of_experience']);
        $this->assertSame($source, $result['experience_source']);
        Http::assertSentCount(1);
    }

    public function test_request_separates_synthetic_examples_from_the_real_cv_and_uses_the_required_schema(): void
    {
        $example = self::examples()[0];
        $this->respond($example['response']);
        app(GeminiCvService::class)->procesarCv($example['cv']);

        Http::assertSent(function ($request) use ($example) {
            $prompt = $request['systemInstruction']['parts'][0]['text'];
            $this->assertSame($example['cv'], $request['contents'][0]['parts'][0]['text']);
            $this->assertStringContainsString('Fecha de referencia del servidor: 2026-11-16', $prompt);
            $this->assertStringContainsString('Nunca copies datos de estos ejemplos al candidato.', $prompt);
            $schema = $request['generationConfig']['responseSchema'];
            foreach (self::examples() as $fixture) {
                $this->assertStringContainsString(json_encode($fixture, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $prompt);
                $this->assertEqualsCanonicalizing($schema['required'], array_keys($fixture['response']));
                foreach ($fixture['response']['work_experience'] as $job) {
                    $this->assertEqualsCanonicalizing($schema['properties']['work_experience']['items']['required'], array_keys($job));
                }
            }

            return $request['generationConfig']['response_mime_type'] === 'application/json';
        });
    }

    public static function invalidResponses(): array
    {
        $example = self::examples()[0];
        $invalidDate = $example['response'];
        $invalidDate['work_experience'][1]['start_date'] = '2025-02';
        $inventedEmployer = $example['response'];
        $inventedEmployer['work_experience'][1]['role'] = 'Cargo inventado';
        $inventedEmployer['work_experience'][1]['employer'] = 'Empresa inventada';

        return [
            'correo inválido' => [array_replace($example['response'], ['email' => 'dirección ilegible']), 'invalid_fields'],
            'lista en un string' => [array_replace($example['response'], ['technical_skills' => 'SQL, Python']), 'invalid_fields'],
            'mes no respaldado por el CV' => [$invalidDate, 'employment_evidence'],
            'cargo y empresa inventados' => [$inventedEmployer, 'employment_evidence'],
        ];
    }

    #[DataProvider('invalidResponses')]
    public function test_examples_do_not_bypass_server_validation(array $response, string $error): void
    {
        $this->respond($response);
        try {
            app(GeminiCvService::class)->procesarCv(self::examples()[0]['cv']);
            $this->fail('Los datos sin respaldo deben rechazarse.');
        } catch (CvProcessingException $exception) {
            $this->assertSame($error, $exception->errorKey);
        }
        Http::assertSentCount(2);
    }
}
