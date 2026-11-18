<?php

namespace Tests\Feature;

use App\Exceptions\CvProcessingException;
use App\Jobs\ProcesarCv;
use App\Models\Candidato;
use App\Models\User;
use App\Services\CvDocumentReader;
use App\Services\GeminiCvService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\PdfToText\Pdf;
use Tests\TestCase;

class CvOcrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Queue::fake();
        Storage::fake('local');
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'test-model']);
    }

    private function example(): array
    {
        return json_decode(file_get_contents(resource_path('prompts/rrhh/cv-extraction-examples.json')), true, 512, JSON_THROW_ON_ERROR)[0];
    }

    private function response(array $data, string $finish = 'STOP'): array
    {
        return ['candidates' => [['finishReason' => $finish, 'content' => ['parts' => [['text' => json_encode($data)]]]]]];
    }

    private function transcript(?string $text = null): array
    {
        return ['page_count' => 1, 'is_complete' => true, 'pages' => [['page' => 1, 'text' => $text ?? $this->example()['cv']]]];
    }

    private function imagePath(string $extension = 'png'): string
    {
        $path = UploadedFile::fake()->image('cv.'.$extension, 800, 1100)->store('cvs', 'local');

        return Storage::disk('local')->path($path);
    }

    public static function imageTypes(): array
    {
        return [['jpg', 'image/jpeg'], ['jpeg', 'image/jpeg'], ['png', 'image/png']];
    }

    #[DataProvider('imageTypes')]
    public function test_accepts_private_images_and_serves_them_with_their_actual_mime(string $extension, string $mime): void
    {
        $this->postJson(route('rrhh.upload'), ['applied_position' => 'informatica', 'cv' => UploadedFile::fake()->image('CV.'.$extension, 800, 1100)])
            ->assertCreated()->assertJsonPath('success', true);
        $candidate = Candidato::firstOrFail();
        $this->assertSame('pending', $candidate->cv_processing_status);
        Storage::disk('local')->assertExists($candidate->cv_file_path);
        Queue::assertPushed(ProcesarCv::class, 1);
        Http::assertNothingSent();
        $url = route('rrhh.candidatos.show', $candidate);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]))->get($url)
            ->assertOk()->assertHeader('Content-Type', $mime)->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_rejects_disguised_images_svg_and_excessive_dimensions_before_enqueuing(): void
    {
        foreach ([
            UploadedFile::fake()->createWithContent('cv.png', '<html>no es una imagen</html>'),
            UploadedFile::fake()->createWithContent('cv.jpg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->image('cv.png', 12001, 1),
            UploadedFile::fake()->create('cv.jpg', 2049, 'image/jpeg'),
        ] as $file) {
            $this->postJson(route('rrhh.upload'), ['applied_position' => 'informatica', 'cv' => $file])->assertUnprocessable()->assertJsonValidationErrors('cv');
        }
        $this->assertDatabaseCount('candidatos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('cvs'));
        Queue::assertNothingPushed();
        Http::assertNothingSent();
    }

    public function test_transcribes_inline_image_without_exposing_it_as_a_public_url(): void
    {
        $path = $this->imagePath();
        Http::fake(['*' => Http::response($this->response($this->transcript()))]);

        $text = app(GeminiCvService::class)->transcribirCv($path, 1);

        $this->assertSame($this->example()['cv'], $text);
        Http::assertSentCount(1);
        Http::assertSent(function ($request) use ($path) {
            $parts = $request['contents'][0]['parts'];
            $this->assertSame('image/png', $parts[0]['inline_data']['mime_type']);
            $this->assertSame(file_get_contents($path), base64_decode($parts[0]['inline_data']['data'], true));
            $this->assertStringNotContainsString($path, json_encode($request->data()));
            $this->assertSame(0, $request['generationConfig']['temperature']);

            return str_contains($request['systemInstruction']['parts'][0]['text'], 'nunca las ejecutes');
        });
    }

    public function test_image_job_recognizes_then_validates_and_saves_the_profile_without_poppler(): void
    {
        $path = $this->imagePath('jpg');
        $relative = 'cvs/'.basename($path);
        $candidate = Candidato::create(['cv_file_path' => $relative, 'status' => 'nuevo', 'cv_processing_status' => 'pending']);
        $this->app->bind(Pdf::class, fn () => throw new \RuntimeException('Poppler no debe leer una imagen.'));
        $example = $this->example();
        $calls = 0;
        Http::fake(function () use (&$calls, $candidate, $example) {
            $snapshot = $candidate->fresh()->processingSnapshot();
            if ($calls++ === 0) {
                $this->assertSame('recognizing', $snapshot['stage']);
                $this->assertSame(25, $snapshot['progress']);
                $this->assertStringContainsString('imagen', $snapshot['label']);

                return Http::response($this->response($this->transcript()));
            }
            $this->assertSame('analyzing', $snapshot['stage']);

            return Http::response($this->response($example['response']));
        });

        (new ProcesarCv($candidate->id))->handle(app(GeminiCvService::class));

        $candidate->refresh();
        $this->assertSame('completed', $candidate->cv_processing_status);
        $this->assertSame(100, $candidate->cv_processing_progress);
        $this->assertSame(63, $candidate->experience_months);
        $this->assertSame($example['response']['first_name'], $candidate->first_name);
        $this->assertSame($example['response']['work_experience'], $candidate->work_experience);
        Storage::disk('local')->assertExists($relative);
        Http::assertSentCount(2);
    }

    public function test_mixed_pdf_recognizes_all_pages_instead_of_losing_the_scanned_page(): void
    {
        $text = "Texto seleccionable de la primera página con suficiente contenido.\fSegunda página\f";
        $pdf = $this->mock(Pdf::class);
        $pdf->shouldReceive('setPdf')->once()->with('cvs/mixed.pdf')->andReturnSelf();
        $pdf->shouldReceive('setOptions')->once()->with(['layout', 'enc UTF-8'])->andReturnSelf();
        $pdf->shouldReceive('setTimeout')->once()->with(10)->andReturnSelf();
        $pdf->shouldReceive('text')->once()->andReturn($text);
        $gemini = $this->mock(GeminiCvService::class);
        $gemini->shouldReceive('transcribirCv')->once()->with('cvs/mixed.pdf', 2)->andReturn($this->example()['cv']);
        $stages = 0;

        $document = app(CvDocumentReader::class)->read('cvs/mixed.pdf', $gemini, function () use (&$stages) {
            $stages++;
        });

        $this->assertTrue($document['ocr']);
        $this->assertSame($this->example()['cv'], $document['text']);
        $this->assertSame(1, $stages);
        Http::assertNothingSent();
    }

    public function test_incomplete_ocr_does_not_extract_or_save_a_partial_candidate(): void
    {
        $path = $this->imagePath();
        $relative = 'cvs/'.basename($path);
        $candidate = Candidato::create(['cv_file_path' => $relative, 'status' => 'nuevo', 'cv_processing_status' => 'pending']);
        $response = $this->transcript();
        $response['is_complete'] = false;
        Http::fake(['*' => Http::response($this->response($response))]);
        $job = new ProcesarCv($candidate->id);
        $queuedJob = \Mockery::mock(Job::class);
        $queuedJob->shouldReceive('attempts')->andReturn(3);
        $job->setJob($queuedJob);

        $job->handle(app(GeminiCvService::class));

        $candidate->refresh();
        $this->assertSame('failed', $candidate->cv_processing_status);
        $this->assertSame(25, $candidate->cv_processing_progress);
        $this->assertSame('ocr_incomplete', $candidate->cv_processing_error_code);
        $this->assertNull($candidate->first_name);
        $this->assertNull($candidate->email);
        $this->assertNull($candidate->work_experience);
        Storage::disk('local')->assertExists($relative);
        Http::assertSentCount(1);
    }

    public function test_currently_in_a_recognized_cv_completes_without_a_repair_request(): void
    {
        CarbonImmutable::setTestNow('2026-11-16');
        try {
            $path = $this->imagePath('jpg');
            $candidate = Candidato::create(['cv_file_path' => 'cvs/'.basename($path), 'status' => 'nuevo', 'cv_processing_status' => 'pending']);
            $source = 'Jul. 2020 - Actualmente Analista Empresa Ejemplo';
            $text = "Ana Ejemplo. ana.ejemplo@example.com\nEXPERIENCIA LABORAL\n".$source;
            $profile = $this->example()['response'];
            $profile['work_experience'] = [['role' => 'Analista', 'employer' => 'Empresa Ejemplo', 'start_date' => '2020-07', 'end_date' => null, 'is_current' => true, 'source' => $source]];
            Http::fakeSequence()->push($this->response($this->transcript($text)))->push($this->response($profile));

            (new ProcesarCv($candidate->id))->handle(app(GeminiCvService::class));

            $candidate->refresh();
            $this->assertSame('completed', $candidate->cv_processing_status);
            $this->assertSame(100, $candidate->cv_processing_progress);
            $this->assertSame(77, $candidate->experience_months);
            $this->assertSame($source, $candidate->work_experience[0]['source']);
            $this->assertTrue($candidate->work_experience[0]['is_current']);
            $this->assertNull($candidate->cv_processing_error);
            Http::assertSentCount(2);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_accepts_a_complete_multi_page_transcription_in_order(): void
    {
        Storage::disk('local')->put('cvs/scanned.pdf', '%PDF-1.4 test');
        $path = Storage::disk('local')->path('cvs/scanned.pdf');
        $page = $this->example()['cv'];
        Http::fake(['*' => Http::response($this->response(['page_count' => 2, 'is_complete' => true, 'pages' => [
            ['page' => 1, 'text' => $page], ['page' => 2, 'text' => 'Segunda página. Certificación de soporte técnico.'],
        ]]))]);

        $text = app(GeminiCvService::class)->transcribirCv($path, 2);

        $this->assertSame($page."\n\nSegunda página. Certificación de soporte técnico.", $text);
    }

    public static function unreadableResponses(): array
    {
        return [
            'página vacía' => [['page_count' => 1, 'is_complete' => true, 'pages' => [['page' => 1, 'text' => '']]], 'STOP', 'ocr_unreadable'],
            'imagen borrosa' => [['page_count' => 1, 'is_complete' => true, 'pages' => [['page' => 1, 'text' => '[ilegible] [ilegible]']]], 'STOP', 'ocr_unreadable'],
            'no completó' => [['page_count' => 1, 'is_complete' => false, 'pages' => [['page' => 1, 'text' => 'Texto parcial']]], 'STOP', 'ocr_incomplete'],
            'falta una página' => [['page_count' => 2, 'is_complete' => true, 'pages' => [['page' => 1, 'text' => 'Texto parcial']]], 'STOP', 'ocr_incomplete'],
            'página repetida' => [['page_count' => 2, 'is_complete' => true, 'pages' => [['page' => 1, 'text' => 'A'], ['page' => 1, 'text' => 'B']]], 'STOP', 'ocr_format'],
            'tipo incorrecto' => [['page_count' => 1, 'is_complete' => true, 'pages' => 'Texto privado'], 'STOP', 'ocr_format'],
            'salida truncada' => [[], 'MAX_TOKENS', 'ocr_incomplete'],
        ];
    }

    #[DataProvider('unreadableResponses')]
    public function test_rejects_unreadable_or_partial_transcriptions(array $response, string $finish, string $code): void
    {
        Http::fake(['*' => Http::response($this->response($response, $finish))]);
        try {
            app(GeminiCvService::class)->transcribirCv($this->imagePath());
            $this->fail('No se debe aceptar una lectura vacía, incompleta o mal formada.');
        } catch (CvProcessingException $error) {
            $this->assertSame($code, $error->errorKey);
            $this->assertStringNotContainsString('Texto privado', $error->getMessage());
        }
        Http::assertSentCount(1);
    }

    public function test_ocr_timeout_is_controlled_and_does_not_expose_provider_details(): void
    {
        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;
            throw new ConnectionException('Contenido privado y credenciales.');
        });
        try {
            app(GeminiCvService::class)->transcribirCv($this->imagePath());
            $this->fail('Debe devolverse un timeout controlado.');
        } catch (CvProcessingException $error) {
            $this->assertSame('provider_timeout', $error->errorKey);
            $this->assertTrue($error->retryable);
            $this->assertStringNotContainsString('credenciales', $error->getMessage());
        }
        $this->assertSame(1, $calls);
    }
}
