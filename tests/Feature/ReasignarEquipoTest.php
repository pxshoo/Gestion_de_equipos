<?php

namespace Tests\Feature;

use App\Mail\EquipoNotificationMail;
use App\Models\Equipo;
use App\Models\NotificationEmail;
use App\Models\Reasignacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReasignarEquipoTest extends TestCase
{
    use RefreshDatabase;

    public function test_reasignacion_actualiza_responsable_y_nombre_y_conserva_datos_del_pc(): void
    {
        Mail::fake();
        NotificationEmail::create(['email' => 'inventario@example.com']);
        $editor = User::factory()->create(['can_editar' => true]);
        $equipo = Equipo::factory()->create(['nombre' => 'Ana', 'asignado_a' => 'Ana', 'departamento' => 'Soporte']);
        $original = $equipo->only(['codigo_inventario', 'numero_serie', 'departamento', 'modelo']);
        $this->actingAs($editor)->patch(route('equipos.reasignar', $equipo), [
            'nuevo_responsable' => '  Pedro Pérez  ', 'equipo_id' => $equipo->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $equipo->refresh();
        $this->assertSame('Pedro Pérez', $equipo->nombre);
        $this->assertSame('Pedro Pérez', $equipo->asignado_a);
        $this->assertSame('Pedro Pérez', $equipo->equipo_reasignado_a);
        $this->assertSame($original, $equipo->only(array_keys($original)));
        $this->assertDatabaseHas('reasignaciones', [
            'equipo_id' => $equipo->id, 'asignado_anterior' => 'Ana',
            'asignado_nuevo' => 'Pedro Pérez', 'cambiado_por_user_id' => $editor->id,
        ]);
        Mail::assertSent(EquipoNotificationMail::class, fn ($mail) => $mail->accion === 'reasignado' && $mail->equipo->nombre === 'Pedro Pérez');
        $this->get(route('dashboard'))->assertOk()->assertSee('Pedro Pérez')->assertSee('Reasignar equipo');
    }

    public function test_usuario_sin_permiso_no_puede_reasignar(): void
    {
        $equipo = Equipo::factory()->create(['asignado_a' => 'Ana']);
        $this->actingAs(User::factory()->create(['can_editar' => false, 'is_super_admin' => false]))
            ->patch(route('equipos.reasignar', $equipo), ['nuevo_responsable' => 'Pedro'])->assertForbidden();
        $this->assertSame('Ana', $equipo->fresh()->asignado_a);
        $this->assertDatabaseCount('reasignaciones', 0);
        $this->get(route('dashboard'))->assertDontSee('id="reasignarEquipoForm"', false);
    }

    public function test_nombre_vacio_o_igual_no_genera_historial(): void
    {
        $equipo = Equipo::factory()->create(['asignado_a' => 'Ana']);
        $this->actingAs(User::factory()->create(['can_editar' => true]));
        foreach (['   ', 'Ana'] as $nombre) {
            $this->patch(route('equipos.reasignar', $equipo), ['nuevo_responsable' => $nombre])
                ->assertSessionHasErrors('nuevo_responsable', null, 'reasignacion');
        }
        $this->assertDatabaseCount('reasignaciones', 0);
        $this->assertSame('Ana', $equipo->fresh()->asignado_a);
    }

    public function test_si_falla_el_historial_se_revierte_el_responsable(): void
    {
        Mail::fake();
        $equipo = Equipo::factory()->create(['nombre' => 'Ana', 'asignado_a' => 'Ana']);
        $this->actingAs(User::factory()->create(['can_editar' => true]));
        Reasignacion::creating(fn () => throw new \RuntimeException('Fallo simulado'));
        try {
            $this->patch(route('equipos.reasignar', $equipo), ['nuevo_responsable' => 'Pedro'])->assertStatus(500);
            $this->assertSame('Ana', $equipo->fresh()->asignado_a);
            $this->assertDatabaseCount('reasignaciones', 0);
            Mail::assertNothingSent();
        } finally {
            Reasignacion::flushEventListeners();
        }
    }

    public function test_edicion_normal_sin_cambio_de_responsable_no_genera_reasignacion(): void
    {
        Mail::fake();
        $equipo = Equipo::factory()->create(['nombre' => 'Ana', 'asignado_a' => 'Ana', 'equipo_reasignado_a' => '']);
        $this->actingAs(User::factory()->create(['can_editar' => true]))
            ->put(route('equipos.update', $equipo), [
                'nombre' => 'Nombre anterior desactualizado', 'asignado_a' => 'Ana',
                'tipo' => 'Computador', 'marca' => 'Dell', 'estado' => 'Bueno',
            ])->assertSessionHasNoErrors();
        $this->assertSame('Ana', $equipo->fresh()->nombre);
        $this->assertDatabaseCount('reasignaciones', 0);
    }

    public function test_formulario_anterior_de_reasignacion_tambien_actualiza_el_nombre(): void
    {
        Mail::fake();
        $equipo = Equipo::factory()->create(['nombre' => 'Ana', 'asignado_a' => 'Ana', 'equipo_reasignado_a' => 'Ana']);
        $this->actingAs(User::factory()->create(['can_editar' => true]))
            ->put(route('equipos.update', $equipo), [
                'nombre' => 'Ana', 'asignado_a' => 'Ana', 'equipo_reasignado_a' => 'Pedro',
                'tipo' => 'Computador', 'marca' => 'Dell', 'estado' => 'Bueno',
            ])->assertSessionHasNoErrors();
        $this->assertSame('Pedro', $equipo->fresh()->nombre);
        $this->assertSame('Pedro', $equipo->fresh()->asignado_a);
        $this->assertDatabaseHas('reasignaciones', ['asignado_anterior' => 'Ana', 'asignado_nuevo' => 'Pedro']);
    }

    public function test_listado_consulta_asignado_a_y_muestra_el_responsable_anterior(): void
    {
        Mail::fake();
        $equipo = Equipo::factory()->create(['nombre' => 'Nombre del PC', 'asignado_a' => 'Ana']);
        $this->actingAs(User::factory()->create(['can_editar' => true]));
        $this->get(route('dashboard'))->assertOk()->assertSee('<div class="fw-semibold">Ana</div>', false)
            ->assertSee('Ex equipo de: Sin registro anterior')->assertDontSee('Asignado a: Nombre del PC');

        foreach (['Pedro', 'María'] as $responsable) {
            $this->patch(route('equipos.reasignar', $equipo), ['nuevo_responsable' => $responsable])
                ->assertSessionHasNoErrors();
        }
        $this->get(route('dashboard'))->assertOk()->assertSee('<div class="fw-semibold">María</div>', false)
            ->assertSee('Ex equipo de: Pedro')->assertDontSee('Ex equipo de: Ana');
        $this->assertDatabaseCount('reasignaciones', 2);
    }

    public function test_sin_asignado_a_no_muestra_el_nombre_del_pc_como_persona(): void
    {
        $equipo = Equipo::factory()->create(['nombre' => 'PC01', 'asignado_a' => null]);
        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertOk()->assertSee('<div class="fw-semibold">Sin asignar</div>', false)->assertDontSee('<div class="fw-semibold">PC01</div>', false);
    }
}
