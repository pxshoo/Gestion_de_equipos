<?php

namespace Tests\Feature;

use App\Exports\CandidatosExport;
use App\Models\Candidato;
use App\Models\CargoPostulacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PositionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Queue::fake();
        Storage::fake('local');
    }

    private function admin(): User
    {
        return User::factory()->create(['can_manage_hr' => true]);
    }

    private function addPosition(string $name = 'Analista de Soporte TI'): CargoPostulacion
    {
        $this->actingAs($this->admin())->from(route('rrhh.index'))
            ->post(route('rrhh.cargos.store'), ['name' => $name])->assertRedirect(route('rrhh.index'))->assertSessionHasNoErrors();

        return CargoPostulacion::latest('id')->firstOrFail();
    }

    public function test_only_users_with_hr_access_can_publish_or_pause_positions(): void
    {
        $position = CargoPostulacion::firstOrFail();
        $this->post(route('rrhh.cargos.store'), ['name' => 'Soporte'])->assertRedirect(route('login'));
        $this->patch(route('rrhh.cargos.status', $position), ['is_active' => false])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['can_manage_hr' => false, 'can_manage_equipment' => true]));
        $this->post(route('rrhh.cargos.store'), ['name' => 'Soporte'])->assertForbidden();
        $this->patch(route('rrhh.cargos.status', $position), ['is_active' => false])->assertForbidden();
        $this->assertDatabaseCount('cargos_postulacion', 4);
        $this->assertTrue($position->fresh()->is_active);
    }

    public function test_existing_positions_are_preserved_and_new_positions_appear_in_public_form(): void
    {
        $this->assertSame(Candidato::CARGOS_POSTULACION, CargoPostulacion::opciones());
        $position = $this->addPosition('  Analista   de Soporte TI  ');
        $this->assertSame('Analista de Soporte TI', $position->name);
        $this->assertTrue($position->is_active);
        $this->assertLessThanOrEqual(64, strlen($position->code));
        $this->get(route('rrhh.postular'))->assertOk()->assertSee($position->name)
            ->assertSee('value="'.$position->code.'"', false);
    }

    public function test_invalid_and_duplicate_names_are_rejected_without_breaking_the_panel(): void
    {
        $this->actingAs($this->admin());
        foreach (['', str_repeat('a', 121), ['Soporte'], 'practicante de informatica', '  PRACTICANTE  DE INFORMÁTICA '] as $name) {
            $this->from(route('rrhh.index'))->post(route('rrhh.cargos.store'), ['name' => $name])
                ->assertSessionHasErrors('name', null, 'positions');
            $this->get(route('rrhh.index'))->assertOk();
        }
        $this->assertDatabaseCount('cargos_postulacion', 4);
    }

    public function test_pausing_hides_position_and_rejects_stale_uploads_but_keeps_previous_applicants(): void
    {
        $position = $this->addPosition();
        $candidate = Candidato::create([
            'applied_position' => $position->code, 'cv_file_path' => 'cvs/example.pdf',
            'status' => 'nuevo', 'cv_processing_status' => 'completed',
        ]);
        $this->patch(route('rrhh.cargos.status', $position), ['is_active' => false])->assertRedirect();
        $this->get(route('rrhh.postular'))->assertOk()->assertDontSee('value="'.$position->code.'"', false);
        $this->postJson(route('rrhh.upload'), [
            'applied_position' => $position->code,
            'cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF"),
        ])->assertUnprocessable()->assertJsonValidationErrors('applied_position');
        $this->assertSame([], Storage::disk('local')->allFiles());
        Queue::assertNothingPushed();
        $this->get(route('rrhh.index', ['applied_position' => $position->code]))->assertOk()
            ->assertViewHas('candidatos', fn ($rows) => $rows->pluck('id')->all() === [$candidate->id]);
        $this->assertSame($position->name, $candidate->fresh()->cargoPostulacion());
        $export = new CandidatosExport(null, ['applied_position' => $position->code]);
        $this->assertSame($position->name, $export->map($export->query()->first())[12]);
        $this->patch(route('rrhh.cargos.status', $position), ['is_active' => true])->assertRedirect();
        $this->get(route('rrhh.postular'))->assertOk()->assertSee('value="'.$position->code.'"', false);
    }

    public function test_new_position_can_receive_applications_and_be_found_by_search_and_export(): void
    {
        $position = $this->addPosition('Técnico de Redes');
        $this->postJson(route('rrhh.upload'), [
            'applied_position' => $position->code,
            'cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF"),
        ])->assertCreated();
        $candidate = Candidato::firstOrFail();
        $this->assertSame($position->code, $candidate->applied_position);
        foreach (['tecnico de redes', 'Técnico de Redes'] as $search) {
            $this->get(route('rrhh.index', ['search' => $search]))->assertOk()
                ->assertViewHas('candidatos', fn ($rows) => $rows->pluck('id')->all() === [$candidate->id]);
            $this->assertSame([$candidate->id], (new CandidatosExport(null, ['search' => $search]))->query()->pluck('id')->all());
        }
        Http::assertNothingSent();
    }

    public function test_empty_catalog_is_explained_and_publishing_status_cannot_be_tampered_with(): void
    {
        $this->actingAs($this->admin());
        $position = CargoPostulacion::firstOrFail();
        $this->patch(route('rrhh.cargos.status', $position), ['is_active' => 'inventado'])->assertSessionHasErrors('is_active', null, 'positions');
        $this->patch(route('rrhh.cargos.status', $position), ['is_active' => false, 'name' => 'Alterado', 'code' => 'alterado'])->assertRedirect();
        $this->assertNotSame('Alterado', $position->fresh()->name);
        CargoPostulacion::query()->update(['is_active' => false]);
        $this->get(route('rrhh.postular'))->assertOk()->assertSee('Por ahora no hay cargos abiertos para postular.');
    }
}
