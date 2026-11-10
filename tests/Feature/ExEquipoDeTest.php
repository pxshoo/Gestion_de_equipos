<?php

namespace Tests\Feature;

use App\Models\Equipo;
use App\Models\Reasignacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ExEquipoDeTest extends TestCase
{
    use RefreshDatabase;

    public function test_puede_editar_y_vaciar_ex_equipo_sin_modificar_historial(): void
    {
        Mail::fake();
        $equipo = Equipo::factory()->create(['nombre' => 'Ana', 'asignado_a' => 'Ana']);
        Reasignacion::create(['equipo_id' => $equipo->id, 'asignado_anterior' => 'Pedro', 'asignado_nuevo' => 'Ana']);
        $this->assertSame('Pedro', $equipo->ex_equipo_de);
        $this->actingAs(User::factory()->create(['can_editar' => true]));

        foreach (['Pablo', ''] as $nombre) {
            $this->put(route('equipos.update', $equipo), [
                'tipo' => 'Computador', 'marca' => 'Dell', 'estado' => 'Bueno',
                'asignado_a' => 'Ana', 'ex_equipo_de' => $nombre,
            ])->assertSessionHasNoErrors();
            $this->assertSame($nombre, $equipo->fresh()->ex_equipo_de);
            $this->assertSame('Ana', $equipo->fresh()->asignado_a);
            $this->get(route('dashboard'))->assertOk()
                ->assertSee('Ex equipo de: ' . ($nombre ?: 'Sin registro anterior'));
        }
        $this->assertDatabaseCount('reasignaciones', 1);
        $this->assertDatabaseHas('reasignaciones', ['asignado_anterior' => 'Pedro']);
    }

    public function test_reasignar_reemplaza_correccion_por_responsable_saliente(): void
    {
        Mail::fake();
        $equipo = Equipo::factory()->create(['nombre' => 'Ana', 'asignado_a' => 'Ana', 'ex_equipo_de' => 'Pablo']);
        $this->actingAs(User::factory()->create(['can_editar' => true]))
            ->patch(route('equipos.reasignar', $equipo), ['nuevo_responsable' => 'María'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Ana', $equipo->fresh()->ex_equipo_de);
        $this->assertSame('María', $equipo->fresh()->asignado_a);
    }

    public function test_usuario_sin_permiso_no_puede_corregir_ex_equipo(): void
    {
        $equipo = Equipo::factory()->create(['ex_equipo_de' => 'Pablo']);
        $this->actingAs(User::factory()->create(['can_editar' => false, 'is_super_admin' => false]))
            ->put(route('equipos.update', $equipo), ['ex_equipo_de' => 'Pedro'])->assertForbidden();
        $this->assertSame('Pablo', $equipo->fresh()->ex_equipo_de);
    }
}
