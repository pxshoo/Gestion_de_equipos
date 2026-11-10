<?php

namespace Tests\Feature;

use App\Models\Reasignacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistorialReasignacionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_registro_antiguo_muestra_destinatario_y_ex_responsable(): void
    {
        $registro = Reasignacion::create([
            'codigo_inventario' => 'EQ-0001', 'equipo_nombre' => 'Francisco Gonzalez',
            'asignado_nuevo' => 'Francisco Gonzalez', 'equipo_reasignado_nuevo' => 'Pablo Paredes',
            'fecha_reasignacion' => now(),
        ]);
        $this->assertSame('Pablo Paredes', $registro->responsable_destino);
        $this->assertSame('Francisco Gonzalez', $registro->responsable_origen);
        $this->actingAs(User::factory()->create())->get(route('reasignaciones.index'))
            ->assertOk()->assertSee('Asignado a:')->assertSee('Ex equipo de:')
            ->assertSeeInOrder(['Asignado a:', 'Pablo Paredes', 'Ex equipo de:', 'Francisco Gonzalez'])
            ->assertDontSee('Equipo reasignado:')->assertDontSee('Equipo reasignado a');
        $this->assertSame('Francisco Gonzalez', $registro->fresh()->asignado_nuevo);
    }

    public function test_cambio_explicito_de_asignacion_prevalece_sobre_campo_antiguo(): void
    {
        $registro = new Reasignacion([
            'asignado_anterior' => 'Sebastian Practicante',
            'asignado_nuevo' => 'Sebastian Rivera Practicante',
            'equipo_reasignado_anterior' => 'Soporte', 'equipo_reasignado_nuevo' => 'Soporte',
        ]);
        $this->assertSame('Sebastian Rivera Practicante', $registro->responsable_destino);
        $this->assertSame('Sebastian Practicante', $registro->responsable_origen);
        $registro->equipo_reasignado_nuevo = 'Sebastian Rivera Practicante';
        $this->assertSame('Sebastian Rivera Practicante', $registro->responsable_destino);
        $this->assertSame('Sebastian Practicante', $registro->responsable_origen);
    }

    public function test_busqueda_encuentra_destinatario_antiguo_y_filtra_resumen(): void
    {
        Reasignacion::create([
            'codigo_inventario' => 'EQ-0001', 'asignado_nuevo' => 'Francisco',
            'equipo_reasignado_nuevo' => 'Pablo Paredes', 'fecha_reasignacion' => now(),
        ]);
        Reasignacion::create([
            'codigo_inventario' => 'EQ-9999', 'asignado_nuevo' => 'Otra persona',
            'fecha_reasignacion' => now(),
        ]);
        $this->actingAs(User::factory()->create())
            ->get(route('reasignaciones.index', ['search' => 'Pablo Paredes']))
            ->assertOk()->assertSee('EQ-0001')->assertDontSee('EQ-9999');
    }
}
