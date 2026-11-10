<?php

namespace Tests\Feature;

use App\Models\Equipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EquipoFotosTest extends TestCase
{
    use RefreshDatabase;

    public function test_creation_and_edit_forms_save_photos_with_equipment(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['can_crear' => true, 'can_editar' => true]));
        $data = ['tipo' => 'Computador', 'marca' => 'Dell', 'estado' => 'Bueno', 'asignado_a' => 'Ana'];
        $this->post(route('equipos.store'), $data + ['fotos' => [UploadedFile::fake()->image('nuevo.jpg')]])->assertSessionHasNoErrors()->assertRedirect();
        $equipo = Equipo::firstOrFail();
        $firstPhoto = $equipo->fotos()->firstOrFail();
        $this->put(route('equipos.update', $equipo), $data + ['fotos' => [UploadedFile::fake()->image('otra.png')]])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(2, $equipo->fotos()->count());
        Storage::disk('local')->assertExists($firstPhoto->ruta);
        $this->get(route('dashboard'))->assertOk()->assertSee('Adjuntar fotos del equipo')->assertSee('enctype="multipart/form-data"', false);
    }

    public function test_editor_submits_multiple_photos_and_authenticated_user_can_view_them(): void
    {
        Storage::fake('local');
        $equipo = Equipo::factory()->create();
        $this->actingAs(User::factory()->create(['can_editar' => true]))
            ->post(route('equipos.fotos.store', $equipo), ['fotos' => [UploadedFile::fake()->image('pc.jpg'), UploadedFile::fake()->image('serie.png')]])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertCount(2, $equipo->fotos);
        foreach ($equipo->fotos as $foto) {
            Storage::disk('local')->assertExists($foto->ruta);
            $this->get(route('equipos.fotos.show', [$equipo, $foto]))->assertOk();
        }
        $this->get(route('dashboard'))->assertOk()->assertSee('Fotos del equipo');
    }

    public function test_invalid_uploads_and_total_limit_are_rejected(): void
    {
        Storage::fake('local');
        $equipo = Equipo::factory()->create();
        $this->actingAs(User::factory()->create(['can_editar' => true]));
        foreach ([UploadedFile::fake()->create('bad.svg', 1, 'image/svg+xml'), UploadedFile::fake()->image('large.jpg')->size(5121)] as $file) {
            $this->post(route('equipos.fotos.store', $equipo), ['fotos' => [$file]])->assertSessionHasErrors(['fotos.0'], null, 'fotos');
        }
        for ($i=0; $i<10; $i++) $equipo->fotos()->create(['ruta' => "equipos/test-$i.jpg"]);
        $this->post(route('equipos.fotos.store', $equipo), ['fotos' => [UploadedFile::fake()->image('extra.jpg')]])->assertSessionHasErrors(['fotos'], null, 'fotos');
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_photo_access_is_scoped_and_deletion_removes_file(): void
    {
        Storage::fake('local');
        $equipo = Equipo::factory()->create();
        Storage::disk('local')->put('equipos/test.jpg', 'image');
        $foto = $equipo->fotos()->create(['ruta' => 'equipos/test.jpg']);
        $this->get(route('equipos.fotos.show', [$equipo, $foto]))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['can_editar' => false]));
        $this->post(route('equipos.fotos.store', $equipo))->assertForbidden();
        $this->delete(route('equipos.fotos.destroy', [$equipo, $foto]))->assertForbidden();
        $this->actingAs(User::factory()->create(['can_editar' => true]));
        $this->get(route('equipos.fotos.show', [Equipo::factory()->create(), $foto]))->assertNotFound();
        $this->delete(route('equipos.fotos.destroy', [$equipo, $foto]))->assertRedirect();
        Storage::disk('local')->assertMissing('equipos/test.jpg');
        $this->assertDatabaseMissing('equipo_fotos', ['id' => $foto->id]);
    }

    public function test_deleting_equipment_cleans_up_its_photos(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        Storage::fake('local');
        $equipo = Equipo::factory()->create();
        Storage::disk('local')->put('equipos/deleted.jpg', 'image');
        $equipo->fotos()->create(['ruta' => 'equipos/deleted.jpg']);
        $this->actingAs(User::factory()->create(['can_eliminar' => true]))
            ->delete(route('equipos.destroy', $equipo))->assertRedirect();
        $this->assertDatabaseMissing('equipo_fotos', ['equipo_id' => $equipo->id]);
        Storage::disk('local')->assertMissing('equipos/deleted.jpg');
    }
}
