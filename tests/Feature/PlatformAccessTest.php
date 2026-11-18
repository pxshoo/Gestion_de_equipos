<?php

namespace Tests\Feature;

use App\Mail\UserAccountMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PlatformAccessTest extends TestCase
{
    use RefreshDatabase;

    public static function accessCases(): array
    {
        return [
            'equipment only' => [true, false, false, 'dashboard'],
            'HR only' => [false, true, false, 'rrhh.index'],
            'both' => [true, true, false, 'plataformas.index'],
            'neither' => [false, false, false, 'plataformas.index'],
            'superadmin' => [false, false, true, 'plataformas.index'],
        ];
    }

    #[DataProvider('accessCases')]
    public function test_login_uses_assigned_platforms_even_when_an_intended_url_exists(bool $equipment, bool $hr, bool $superadmin, string $route): void
    {
        $user = User::factory()->create(['can_manage_equipment' => $equipment, 'can_manage_hr' => $hr, 'is_super_admin' => $superadmin]);

        $this->withSession(['url.intended' => 'https://example.com/unrelated'])->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route($route))->assertSessionMissing('url.intended');
        $this->assertAuthenticatedAs($user);
    }

    #[DataProvider('accessCases')]
    public function test_home_and_authenticated_guest_routes_use_the_same_destination(bool $equipment, bool $hr, bool $superadmin, string $route): void
    {
        $this->actingAs(User::factory()->create(['can_manage_equipment' => $equipment, 'can_manage_hr' => $hr, 'is_super_admin' => $superadmin]));
        $this->get('/')->assertRedirect(route($route));
        $this->get('/login')->assertRedirect(route($route));

        $response = $this->get(route('plataformas.index'));
        if ($route === 'plataformas.index') {
            $response->assertOk()->assertSee($equipment || $hr || $superadmin ? '¿Dónde quieres trabajar?' : 'Aún no tienes una plataforma asignada');
        } else {
            $response->assertRedirect(route($route));
        }
    }

    public function test_hr_only_users_cannot_access_any_equipment_endpoint_even_with_action_flags(): void
    {
        $user = User::factory()->create(['can_manage_equipment' => false, 'can_manage_hr' => true, 'can_crear' => true, 'can_editar' => true, 'can_eliminar' => true]);
        $this->actingAs($user);
        $endpoints = [
            ['GET', '/dashboard'], ['GET', '/reasignaciones'], ['GET', '/equipos/metrics'], ['GET', '/equipos/export'],
            ['POST', '/equipos'], ['PUT', '/equipos/999'], ['PATCH', '/equipos/999/reasignar'], ['DELETE', '/equipos/999'],
            ['GET', '/equipos/999/fotos/999'], ['POST', '/equipos/999/fotos'], ['DELETE', '/equipos/999/fotos/999'],
            ['POST', '/notificacion-correos'], ['DELETE', '/notificacion-correos/999'],
        ];
        foreach ($endpoints as [$method, $url]) {
            $this->json($method, $url)->assertForbidden();
        }
        $this->assertFalse($user->puedeCrear());
        $this->assertFalse($user->puedeEditar());
        $this->assertFalse($user->puedeEliminar());
        $this->get('/rrhh')->assertOk()->assertDontSee('title="Gestión de equipos"', false);
    }

    public function test_equipment_only_users_cannot_access_any_hr_endpoint(): void
    {
        $this->actingAs(User::factory()->create(['can_manage_equipment' => true, 'can_manage_hr' => false]));
        foreach ([['GET', '/rrhh'], ['GET', '/rrhh/candidatos/export'], ['GET', '/rrhh/candidatos/progreso'], ['GET', '/rrhh/candidatos/999/cv'], ['GET', '/rrhh/candidatos/999/detalles'], ['POST', '/rrhh/candidatos/999/procesar'], ['PATCH', '/rrhh/candidatos/999/status'], ['DELETE', '/rrhh/candidatos/999']] as [$method, $url]) {
            $this->json($method, $url)->assertForbidden();
        }
        $this->get('/dashboard')->assertOk();
    }

    public function test_one_login_can_visit_both_platforms_and_logout_ends_access_to_both(): void
    {
        $user = User::factory()->create(['can_manage_equipment' => true, 'can_manage_hr' => true]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('plataformas.index'));
        $this->get('/dashboard')->assertOk();
        $this->get('/rrhh')->assertOk();
        $this->post('/logout')->assertRedirect('/');
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/rrhh')->assertRedirect(route('login'));
        $this->get('/plataformas')->assertRedirect(route('login'));
    }

    public function test_only_superadmin_can_grant_platform_access_and_cannot_remove_superadmin_access(): void
    {
        Mail::fake();
        $user = User::factory()->create(['can_manage_equipment' => false, 'can_manage_hr' => true]);
        $this->actingAs($user)->put(route('usuarios.update', $user), ['name' => $user->name, 'email' => $user->email, 'can_manage_equipment' => true])->assertForbidden();
        $this->actingAs($user)->post(route('usuarios.store'), [])->assertForbidden();
        $user->refresh();
        $this->assertFalse($user->can_manage_equipment);

        $admin = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($admin);
        foreach ([[true, false], [false, true], [true, true], [false, false]] as [$equipment, $hr]) {
            $this->put(route('usuarios.update', $user), ['name' => $user->name, 'email' => $user->email, 'can_manage_equipment' => $equipment, 'can_manage_hr' => $hr])->assertSessionHasNoErrors();
            $this->assertSame($equipment, $user->fresh()->can_manage_equipment);
            $this->assertSame($hr, $user->fresh()->can_manage_hr);
        }
        Mail::assertSent(UserAccountMail::class);
        $this->put(route('usuarios.update', $admin), ['name' => $admin->name, 'email' => $admin->email, 'can_manage_equipment' => false, 'can_manage_hr' => false, 'is_super_admin' => false])->assertSessionHasNoErrors();
        $this->assertTrue($admin->fresh()->puedeElegirPlataforma());
    }

    public function test_permissions_are_rechecked_after_being_revoked_in_an_open_session(): void
    {
        $user = User::factory()->create(['can_manage_equipment' => true, 'can_manage_hr' => true]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/dashboard')->assertOk();
        User::whereKey($user->id)->update(['can_manage_equipment' => false]);
        auth()->forgetGuards();
        $this->get('/dashboard')->assertForbidden()->assertSee('Volver al inicio')->assertSee('href="'.route('rrhh.index').'"', false);
        $this->get('/rrhh')->assertOk();
        User::whereKey($user->id)->update(['can_manage_hr' => false]);
        auth()->forgetGuards();
        $this->get('/rrhh')->assertForbidden()->assertSee('Volver al inicio')->assertSee('href="'.route('plataformas.index').'"', false);
        $this->get('/plataformas')->assertOk()->assertSee('Aún no tienes una plataforma asignada');
    }

    public function test_new_accounts_do_not_receive_platform_access_from_database_defaults(): void
    {
        $user = User::create(['name' => 'Sin permisos', 'email' => 'pending@example.com', 'password' => 'password'])->refresh();
        $this->assertFalse($user->puedeGestionarEquipos());
        $this->assertFalse($user->puedeGestionarRRHH());
    }

    public function test_superadmin_can_create_each_access_combination_without_granting_superadmin_from_input(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        foreach ([[true, false], [false, true], [true, true], [false, false]] as $index => [$equipment, $hr]) {
            $email = 'access'.$index.'@example.com';
            $this->post(route('usuarios.store'), ['name' => 'Usuario', 'email' => $email, 'password' => 'password123', 'can_manage_equipment' => $equipment, 'can_manage_hr' => $hr, 'is_super_admin' => true])->assertSessionHasNoErrors();
            $created = User::where('email', $email)->firstOrFail();
            $this->assertSame($equipment, $created->can_manage_equipment);
            $this->assertSame($hr, $created->can_manage_hr);
            $this->assertFalse($created->isSuperAdmin());
        }
    }

    public function test_profile_update_cannot_escalate_platform_or_superadmin_permissions(): void
    {
        $user = User::factory()->create(['can_manage_equipment' => false, 'can_manage_hr' => false]);
        $this->actingAs($user)->patch(route('profile.update'), ['name' => $user->name, 'email' => $user->email, 'can_manage_equipment' => true, 'can_manage_hr' => true, 'is_super_admin' => true])->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->puedeGestionarEquipos());
        $this->assertFalse($user->fresh()->puedeGestionarRRHH());
        $this->assertFalse($user->fresh()->isSuperAdmin());
    }

    public function test_invalid_access_values_are_rejected_without_changing_permissions(): void
    {
        $user = User::factory()->create(['can_manage_equipment' => false, 'can_manage_hr' => false]);
        $this->actingAs(User::factory()->create(['is_super_admin' => true]))->putJson(route('usuarios.update', $user), ['name' => $user->name, 'email' => $user->email, 'can_manage_equipment' => 'all', 'can_manage_hr' => 'all'])->assertUnprocessable()->assertJsonValidationErrors(['can_manage_equipment', 'can_manage_hr']);
        $this->assertFalse($user->fresh()->puedeElegirPlataforma());
    }

    public function test_access_denied_for_hr_offers_equipment_home_and_keeps_json_responses(): void
    {
        $this->actingAs(User::factory()->create(['can_manage_equipment' => true, 'can_manage_hr' => false]));
        $this->get('/rrhh')->assertForbidden()->assertSee('No tienes acceso a esta sección')->assertSee('href="'.route('dashboard').'"', false)->assertSee('Cerrar sesión');
        $this->getJson('/rrhh')->assertForbidden()->assertJsonStructure(['message'])->assertDontSee('<html', false);
    }

    public function test_action_denied_with_both_platforms_returns_to_the_selector(): void
    {
        $this->actingAs(User::factory()->create(['can_manage_equipment' => true, 'can_manage_hr' => true, 'can_crear' => false]));
        $this->post('/equipos')->assertForbidden()->assertSee('Volver al inicio')->assertSee('href="'.route('plataformas.index').'"', false);
    }

    public function test_anonymous_forbidden_page_offers_login_without_authenticated_navigation(): void
    {
        \Illuminate\Support\Facades\Route::get('/test-access-denied', fn () => abort(403));
        $this->get('/test-access-denied')->assertForbidden()->assertSee('Volver al inicio')->assertSee('href="'.route('login').'"', false)->assertDontSee('Cerrar sesión');
    }
}
