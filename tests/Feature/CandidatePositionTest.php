<?php

namespace Tests\Feature;

use App\Exports\CandidatosExport;
use App\Jobs\ProcesarCv;
use App\Models\Candidato;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CandidatePositionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Queue::fake();
        Storage::fake('local');
    }

    private function candidate(?string $position, array $extra = []): Candidato
    {
        return Candidato::create(array_merge([
            'first_name' => 'Candidato', 'last_name' => 'de prueba',
            'applied_position' => $position, 'cv_file_path' => 'cvs/example.pdf',
            'status' => 'nuevo', 'cv_processing_status' => 'pending',
        ], $extra));
    }

    public function test_public_upload_requires_one_of_the_four_positions_before_saving(): void
    {
        foreach ([null, 'inventado', 'sin_cargo', ['informatica']] as $position) {
            $this->postJson(route('rrhh.upload'), [
                'applied_position' => $position,
                'cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF"),
            ])->assertUnprocessable()->assertJsonValidationErrors('applied_position');
        }
        $this->assertDatabaseCount('candidatos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Queue::assertNothingPushed();
        Http::assertNothingSent();
    }

    public function test_each_position_is_saved_and_available_before_cv_extraction(): void
    {
        foreach (Candidato::CARGOS_POSTULACION as $position => $label) {
            $this->postJson(route('rrhh.upload'), [
                'applied_position' => $position,
                'cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF"),
            ])->assertCreated();
            $candidate = Candidato::latest('id')->firstOrFail();
            $this->assertSame($position, $candidate->applied_position);
            $this->assertSame($label, $candidate->cargoPostulacion());
            $this->assertSame('pending', $candidate->cv_processing_status);
            Storage::disk('local')->assertExists($candidate->cv_file_path);
        }
        Queue::assertPushed(ProcesarCv::class, 4);
        Http::assertNothingSent();
    }

    public function test_position_filter_counts_pagination_and_export_share_the_same_scope(): void
    {
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        foreach (range(1, 11) as $number) {
            $this->candidate('informatica');
        }
        $electric = $this->candidate('electricidad');
        $legacy = $this->candidate(null);
        $this->candidate('informatica', ['status' => 'rechazado']);
        $filters = ['applied_position' => 'informatica', 'status' => 'nuevo', 'chart_period' => 'day'];
        $response = $this->get(route('rrhh.index', $filters))->assertOk()
            ->assertViewHas('positionCounts', ['informatica' => 11, 'electricidad' => 1, 'sin_cargo' => 1]);
        $rows = $response->viewData('candidatos');
        $this->assertSame(11, $rows->total());
        $this->assertCount(10, $rows);
        $this->assertStringContainsString('applied_position=informatica', $rows->nextPageUrl());
        $this->assertStringContainsString('chart_period=day', $rows->nextPageUrl());
        $this->get($rows->nextPageUrl())->assertOk()
            ->assertViewHas('candidatos', fn ($rows) => $rows->count() === 1);
        $export = new CandidatosExport(null, ['applied_position' => 'informatica', 'status' => 'nuevo']);
        $this->assertSame(11, $export->query()->count());
        $this->assertSame('Practicante de Informática', $export->map($export->query()->first())[12]);
        $this->get(route('rrhh.index', ['applied_position' => 'sin_cargo']))->assertOk()
            ->assertViewHas('candidatos', fn ($rows) => $rows->pluck('id')->all() === [$legacy->id]);
        $this->assertSame('Sin cargo indicado', $legacy->cargoPostulacion());
        $this->assertSame([$electric->id], (new CandidatosExport(null, ['applied_position' => 'electricidad']))->query()->pluck('id')->all());
    }

    public function test_search_finds_positions_with_or_without_accents_and_keeps_other_filters(): void
    {
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $candidate = $this->candidate('planificacion_proyectos');
        $this->candidate('electricidad');
        $this->candidate('planificacion_proyectos', ['status' => 'rechazado']);
        foreach (['planificacion', 'Planificación', 'Practicante de Planificación y Proyectos'] as $search) {
            $filters = ['search' => $search, 'status' => 'nuevo'];
            $this->get(route('rrhh.index', $filters))->assertOk()
                ->assertViewHas('candidatos', fn ($rows) => $rows->pluck('id')->all() === [$candidate->id]);
            $this->assertSame([$candidate->id], (new CandidatosExport(null, $filters))->query()->pluck('id')->all());
        }
    }

    public function test_unknown_position_filters_are_rejected_in_list_and_export(): void
    {
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        foreach (['inventado', ['informatica']] as $position) {
            foreach (['rrhh.index', 'rrhh.export'] as $route) {
                $this->getJson(route($route, ['applied_position' => $position]))
                    ->assertUnprocessable()->assertJsonValidationErrors('applied_position');
            }
        }
    }

    public function test_portal_retains_selection_after_validation_and_groups_and_details_show_position(): void
    {
        $this->from(route('rrhh.postular'))->post(route('rrhh.upload'), ['applied_position' => 'administracion'])
            ->assertRedirect(route('rrhh.postular'))->assertSessionHasErrors('cv')
            ->assertSessionHasInput('applied_position', 'administracion');
        $this->get(route('rrhh.postular'))->assertOk()->assertSee('¿A qué cargo quieres postular?');
        $candidate = $this->candidate('administracion');
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $this->get(route('rrhh.index'))->assertOk()->assertSee('data-position="administracion"', false);
        $this->get(route('rrhh.candidatos.details', $candidate))->assertOk()
            ->assertSee('Cargo al que postula')->assertSee('Practicante de Administración');
    }
}
