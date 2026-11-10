<?php

namespace Tests\Feature;

use App\Models\Departamento;
use App\Models\Equipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DepartamentoTest extends TestCase
{
    use RefreshDatabase;

    private function datos(array $extra = []): array
    {
        return array_merge(['tipo' => 'Computador', 'marca' => 'Dell', 'estado' => 'Bueno'], $extra);
    }

    public function test_departamentos_iniciales_y_equipos_sin_departamento(): void
    {
        $this->assertDatabaseCount('departamentos', 7);
        $equipo = Equipo::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()->assertSee('Instalaciones Chiloé')->assertSee('Sin departamento')
            ->assertSee($equipo->codigo_inventario);
    }

    public function test_otro_se_guarda_y_permanece_disponible_sin_equipos(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create(['can_crear' => true]));
        $this->post(route('equipos.store'), $this->datos(['departamento' => '  Finanzas  ']))
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('equipos', ['departamento' => 'Finanzas']);
        Equipo::where('departamento', 'Finanzas')->delete();
        $this->assertDatabaseHas('departamentos', ['nombre' => 'Finanzas']);
        $this->get(route('dashboard'))->assertOk()->assertSee('Finanzas');
    }

    public function test_reutiliza_departamentos_sin_duplicar_por_mayusculas_o_acentos(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create(['can_crear' => true]));
        $this->post(route('equipos.store'), $this->datos(['departamento' => 'administracion']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('departamentos', 7);
        $this->assertDatabaseHas('equipos', ['departamento' => 'Administración']);
    }

    public function test_filtro_se_aplica_a_listado_metricas_y_exportacion(): void
    {
        $this->freezeTime();
        $soporte = Equipo::factory()->create(['departamento' => 'Soporte']);
        $otro = Equipo::factory()->create(['departamento' => 'Desarrollo']);
        $this->actingAs(User::factory()->create());
        $this->get(route('dashboard', ['departamento' => 'Soporte']))
            ->assertOk()->assertSee($soporte->codigo_inventario)->assertDontSee($otro->codigo_inventario)
            ->assertSee('name="departamento" value="Soporte"', false);
        $this->getJson(route('equipos.metrics', ['departamento' => 'Soporte']))
            ->assertOk()->assertJsonPath('total', 1);

        \Maatwebsite\Excel\Facades\Excel::fake();
        $this->get(route('equipos.export', ['departamento' => 'Soporte']))->assertOk();
        \Maatwebsite\Excel\Facades\Excel::assertDownloaded(
            'inventario-equipos-' . now()->format('Y-m-d_His') . '.xlsx',
            fn ($export) => $export->query()->pluck('id')->all() === [$soporte->id],
        );
    }

    public function test_usuario_sin_permiso_no_puede_crear_departamento_con_equipo(): void
    {
        $this->actingAs(User::factory()->create(['can_crear' => false, 'is_super_admin' => false]))
            ->post(route('equipos.store'), $this->datos(['departamento' => 'Restringido']))->assertForbidden();
        $this->assertDatabaseMissing('departamentos', ['nombre' => 'Restringido']);
    }

    public function test_puede_cambiar_y_quitar_el_departamento(): void
    {
        Mail::fake();
        $equipo = Equipo::factory()->create(['departamento' => 'Soporte']);
        $this->actingAs(User::factory()->create(['can_editar' => true]));
        $this->put(route('equipos.update', $equipo), $this->datos(['departamento' => 'Proyectos']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Proyectos', $equipo->fresh()->departamento);
        $this->put(route('equipos.update', $equipo), $this->datos(['departamento' => '']))
            ->assertSessionHasNoErrors();
        $this->assertNull($equipo->fresh()->departamento);
    }
}
