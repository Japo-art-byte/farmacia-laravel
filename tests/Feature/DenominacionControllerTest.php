<?php

namespace Tests\Feature;

use App\Models\DenominacionComunInternacional;
use App\Models\Sinonimia;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DenominacionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_denominations(): void
    {
        $this->get(route('admin.denominaciones.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_denominations_and_related_synonyms(): void
    {
        $user = User::factory()->create();
        $denominacion = DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);
        Sinonimia::query()->create([
            'denominacion_comun_internacional_id' => $denominacion->id,
            'nombre' => 'Acetaminofén',
        ]);

        $this->actingAs($user)
            ->get(route('admin.denominaciones.index'))
            ->assertOk()
            ->assertSee('Denominaciones')
            ->assertSee('Paracetamol')
            ->assertSee('Acetaminofén')
            ->assertSee('createDenominacionModal')
            ->assertSee('editDenominacionModal-'.$denominacion->id)
            ->assertSee('deleteDenominacionModal-'.$denominacion->id);
    }

    public function test_denomination_is_created_with_a_unique_name(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.denominaciones.store'), ['nombre' => 'Ibuprofeno'])
            ->assertRedirect(route('admin.denominaciones.index'))
            ->assertSessionHas('success', 'Denominación creada correctamente.');

        $this->assertDatabaseHas('denominaciones_comunes_internacionales', ['nombre' => 'Ibuprofeno']);
    }

    public function test_denomination_name_is_required_and_unique(): void
    {
        $user = User::factory()->create();
        DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);

        $this->actingAs($user)
            ->post(route('admin.denominaciones.store'), ['nombre' => 'Paracetamol'])
            ->assertSessionHasErrors('nombre');

        $this->actingAs($user)
            ->post(route('admin.denominaciones.store'), ['nombre' => ''])
            ->assertSessionHasErrors('nombre');

        $this->assertDatabaseCount('denominaciones_comunes_internacionales', 1);
    }

    public function test_denomination_can_be_updated_without_rejecting_its_current_name(): void
    {
        $user = User::factory()->create();
        $denominacion = DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);

        $this->actingAs($user)
            ->put(route('admin.denominaciones.update', $denominacion), ['nombre' => 'Paracetamol'])
            ->assertRedirect(route('admin.denominaciones.index'))
            ->assertSessionHas('success', 'Denominación actualizada correctamente.');

        $this->assertDatabaseHas('denominaciones_comunes_internacionales', ['nombre' => 'Paracetamol']);
    }

    public function test_denomination_cannot_be_updated_to_another_denomination_name(): void
    {
        $user = User::factory()->create();
        $denominacion = DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);
        DenominacionComunInternacional::query()->create(['nombre' => 'Ibuprofeno']);

        $this->actingAs($user)
            ->put(route('admin.denominaciones.update', $denominacion), ['nombre' => 'Ibuprofeno'])
            ->assertSessionHasErrors('nombre');
    }

    public function test_denomination_cannot_be_deleted_while_synonyms_exist(): void
    {
        $user = User::factory()->create();
        $denominacion = DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);
        Sinonimia::query()->create([
            'denominacion_comun_internacional_id' => $denominacion->id,
            'nombre' => 'Acetaminofén',
        ]);

        $this->actingAs($user)
            ->delete(route('admin.denominaciones.destroy', $denominacion))
            ->assertRedirect(route('admin.denominaciones.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('denominaciones_comunes_internacionales', ['id' => $denominacion->id]);
    }

    public function test_denomination_can_be_deleted_when_it_has_no_synonyms(): void
    {
        $user = User::factory()->create();
        $denominacion = DenominacionComunInternacional::query()->create(['nombre' => 'Vitamina K']);

        $this->actingAs($user)
            ->delete(route('admin.denominaciones.destroy', $denominacion))
            ->assertRedirect(route('admin.denominaciones.index'))
            ->assertSessionHas('success', 'Denominación eliminada correctamente.');

        $this->assertDatabaseMissing('denominaciones_comunes_internacionales', ['id' => $denominacion->id]);
    }

    public function test_search_filters_denominations_by_synonym_and_is_preserved(): void
    {
        $user = User::factory()->create();
        $paracetamol = DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);
        Sinonimia::query()->create([
            'denominacion_comun_internacional_id' => $paracetamol->id,
            'nombre' => 'Acetaminofén',
        ]);
        DenominacionComunInternacional::query()->create(['nombre' => 'Ibuprofeno']);

        $this->actingAs($user)
            ->get(route('admin.denominaciones.index', ['search' => 'Acetaminofén']))
            ->assertOk()
            ->assertSee('Paracetamol')
            ->assertDontSee('Ibuprofeno')
            ->assertSee('value="Acetaminofén"', false);
    }

    public function test_synonym_is_created_for_a_denomination(): void
    {
        $user = User::factory()->create();
        $denominacion = DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);

        $this->actingAs($user)
            ->post(route('admin.denominaciones.sinonimias.store', $denominacion), ['nombre' => 'Acetaminofén'])
            ->assertRedirect(route('admin.denominaciones.index'))
            ->assertSessionHas('success', 'Sinonimia creada correctamente.');

        $this->assertDatabaseHas('sinonimias', [
            'denominacion_comun_internacional_id' => $denominacion->id,
            'nombre' => 'Acetaminofén',
        ]);
    }

    public function test_duplicate_synonym_in_the_same_denomination_is_rejected(): void
    {
        $user = User::factory()->create();
        $denominacion = DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);
        Sinonimia::query()->create([
            'denominacion_comun_internacional_id' => $denominacion->id,
            'nombre' => 'Acetaminofén',
        ]);

        $this->actingAs($user)
            ->post(route('admin.denominaciones.sinonimias.store', $denominacion), ['nombre' => 'Acetaminofén'])
            ->assertSessionHasErrors('nombre');

        $this->assertDatabaseCount('sinonimias', 1);
    }

    public function test_synonym_can_be_updated(): void
    {
        $user = User::factory()->create();
        $denominacion = DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);
        $sinonimia = Sinonimia::query()->create([
            'denominacion_comun_internacional_id' => $denominacion->id,
            'nombre' => 'Acetaminofén',
        ]);

        $this->actingAs($user)
            ->put(route('admin.denominaciones.sinonimias.update', [$denominacion, $sinonimia]), ['nombre' => 'Paracetamol INN'])
            ->assertRedirect(route('admin.denominaciones.index'))
            ->assertSessionHas('success', 'Sinonimia actualizada correctamente.');

        $this->assertDatabaseHas('sinonimias', ['id' => $sinonimia->id, 'nombre' => 'Paracetamol INN']);
    }

    public function test_synonym_from_another_denomination_cannot_be_updated(): void
    {
        $user = User::factory()->create();
        $paracetamol = DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);
        $ibuprofeno = DenominacionComunInternacional::query()->create(['nombre' => 'Ibuprofeno']);
        $sinonimia = Sinonimia::query()->create([
            'denominacion_comun_internacional_id' => $paracetamol->id,
            'nombre' => 'Acetaminofén',
        ]);

        $this->actingAs($user)
            ->put(route('admin.denominaciones.sinonimias.update', [$ibuprofeno, $sinonimia]), ['nombre' => 'Modificada'])
            ->assertNotFound();

        $this->assertSame('Acetaminofén', $sinonimia->fresh()->nombre);
    }

    public function test_synonym_cannot_be_deleted_while_products_exist(): void
    {
        $user = User::factory()->create();
        $denominacion = DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);
        $sinonimia = Sinonimia::query()->create([
            'denominacion_comun_internacional_id' => $denominacion->id,
            'nombre' => 'Acetaminofén',
        ]);
        DB::table('productos')->insert([
            'codigo_producto' => 'MED-SIN-001',
            'sinonimia_id' => $sinonimia->id,
        ]);

        $this->actingAs($user)
            ->delete(route('admin.denominaciones.sinonimias.destroy', [$denominacion, $sinonimia]))
            ->assertRedirect(route('admin.denominaciones.index'))
            ->assertSessionHas('error', 'No se puede eliminar una sinonimia que tiene productos asociados.');

        $this->assertModelExists($sinonimia);
    }

    public function test_synonym_can_be_deleted_without_products(): void
    {
        $user = User::factory()->create();
        $denominacion = DenominacionComunInternacional::query()->create(['nombre' => 'Paracetamol']);
        $sinonimia = Sinonimia::query()->create([
            'denominacion_comun_internacional_id' => $denominacion->id,
            'nombre' => 'Acetaminofén',
        ]);

        $this->actingAs($user)
            ->delete(route('admin.denominaciones.sinonimias.destroy', [$denominacion, $sinonimia]))
            ->assertRedirect(route('admin.denominaciones.index'))
            ->assertSessionHas('success', 'Sinonimia eliminada correctamente.');

        $this->assertDatabaseMissing('sinonimias', ['id' => $sinonimia->id]);
    }
}
