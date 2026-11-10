<?php

namespace Tests\Feature;

use App\Models\Equipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_equipment_returns_to_its_form_with_input_preserved(): void
    {
        $this->actingAs(User::factory()->create(['can_crear' => true]));
        $this->from(route('dashboard'))->post(route('equipos.store'), [
            '_method' => 'POST', 'tipo' => 'Computador', 'asignado_a' => 'Ana', 'estado' => 'Bueno',
        ])->assertRedirect(route('dashboard'))->assertSessionHasErrors(['marca'], null, 'equipo')->assertSessionHasInput('asignado_a', 'Ana');
        $this->assertDatabaseCount('equipos', 0);
    }

    public function test_json_requests_receive_json_validation_and_authentication_errors(): void
    {
        $this->getJson(route('equipos.metrics'))->assertUnauthorized()->assertJsonStructure(['message']);
        $this->actingAs(User::factory()->create(['can_crear' => true]));
        $this->postJson(route('equipos.store'), [])->assertUnprocessable()->assertJsonValidationErrors(['tipo','marca','estado']);
    }

    public function test_home_redirects_authenticated_users_to_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_invalid_edit_keeps_existing_equipment_unchanged(): void
    {
        $equipo=Equipo::factory()->create(['asignado_a'=>'Ana']);
        $this->actingAs(User::factory()->create(['can_editar'=>true]))->from(route('dashboard'))
            ->put(route('equipos.update',$equipo), ['_equipo_id'=>$equipo->id,'tipo'=>'Computador','estado'=>'Bueno','asignado_a'=>'Pedro'])
            ->assertSessionHasErrors(['marca'], null, 'equipo');
        $this->assertSame('Ana',$equipo->fresh()->asignado_a);
    }
}
