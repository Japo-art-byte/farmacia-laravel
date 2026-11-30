<?php

namespace Tests\Feature;

use App\Models\InspeccionTecnica;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\InspeccionTecnicaSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InspeccionTecnicaControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_inspections(): void
    {
        $this->get(route('admin.inspecciones_tecnicas.index'))->assertRedirect(route('login'));
    }

    public function test_inspections_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('inspecciones_tecnicas', [
            'id',
            'producto_id',
            'fecha',
            'inspector',
            'resultado',
            'descripcion',
            'hallazgos',
            'recomendaciones',
        ]));
    }

    public function test_authenticated_user_sees_inspections_and_crud_modals(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create(['codigo_producto' => 'MED-INS']);
        $inspeccion = InspeccionTecnica::factory()->for($producto)->create(['resultado' => 'observado']);

        $this->actingAs($user)
            ->get(route('admin.inspecciones_tecnicas.index'))
            ->assertOk()
            ->assertSee('Inspección técnica')
            ->assertSee('MED-INS')
            ->assertSee('Observado')
            ->assertSee('createInspeccionModal')
            ->assertSee('editInspeccionModal-'.$inspeccion->id)
            ->assertSee('deleteInspeccionModal-'.$inspeccion->id);
    }

    public function test_inspection_is_created_and_product_summary_is_synchronized(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create([
            'codigo_producto' => 'MED-SYNC',
            'imagen' => Producto::generarImagen(['codigo' => 'MED-SYNC', 'comercial' => 'Prueba']),
            'imagen_generada' => true,
        ]);
        $imagenAnterior = $producto->imagen;

        $this->actingAs($user)
            ->post(route('admin.inspecciones_tecnicas.store'), [
                'producto_id' => $producto->id,
                'fecha' => '2026-11-28',
                'inspector' => 'Japo',
                'resultado' => 'aprobado',
                'descripcion' => 'Revisión de empaque',
                'hallazgos' => 'Empaque íntegro y lote legible',
                'recomendaciones' => 'Conservar en lugar seco',
            ])
            ->assertRedirect(route('admin.inspecciones_tecnicas.index'))
            ->assertSessionHas('success', 'Inspección técnica registrada correctamente.');

        $this->assertDatabaseHas('inspecciones_tecnicas', [
            'producto_id' => $producto->id,
            'fecha' => '2026-11-28',
            'resultado' => 'aprobado',
            'hallazgos' => 'Empaque íntegro y lote legible',
        ]);

        $producto->refresh();
        $this->assertStringContainsString('Aprobado', $producto->ultimaInspeccionTecnica->resumen());
        $this->assertStringContainsString('Empaque íntegro y lote legible', $producto->ultimaInspeccionTecnica->resumen());
        $this->assertNotSame($imagenAnterior, $producto->imagen);
        $this->assertStringContainsString('Empaque íntegro y lote legible', base64_decode(substr($producto->imagen, strlen('data:image/svg+xml;base64,'))));
    }

    public function test_failed_product_image_regeneration_shows_a_simple_error_and_rolls_back(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create([
            'codigo_producto' => 'MED-FALLO-INS',
            'imagen' => Producto::generarImagen(['codigo' => 'MED-FALLO-INS', 'comercial' => 'Prueba']),
            'imagen_generada' => true,
        ]);

        DB::statement("CREATE TRIGGER fallo_regeneracion_imagen BEFORE UPDATE ON productos BEGIN SELECT RAISE(ABORT, 'fallo'); END");

        $response = $this->actingAs($user)
            ->from(route('admin.inspecciones_tecnicas.index'))
            ->post(route('admin.inspecciones_tecnicas.store'), [
                'producto_id' => $producto->id,
                'fecha' => '2026-11-28',
                'inspector' => 'Japo',
                'resultado' => 'aprobado',
                'hallazgos' => 'Lote revisado sin hallazgos',
            ]);

        $response->assertRedirect(route('admin.inspecciones_tecnicas.index'))
            ->assertSessionHas('error', 'No se pudo guardar la imagen del producto.');
        $this->assertDatabaseMissing('inspecciones_tecnicas', ['producto_id' => $producto->id]);
    }

    public function test_inspection_requires_product_date_and_result(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.inspecciones_tecnicas.store'), [])
            ->assertSessionHasErrors(['producto_id', 'fecha', 'resultado']);

        $this->assertDatabaseCount('inspecciones_tecnicas', 0);
    }

    public function test_inspection_can_be_updated(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create();
        $inspeccion = InspeccionTecnica::factory()->for($producto)->create(['resultado' => 'aprobado']);

        $this->actingAs($user)
            ->put(route('admin.inspecciones_tecnicas.update', $inspeccion), [
                'producto_id' => $producto->id,
                'fecha' => '2026-11-27',
                'resultado' => 'rechazado',
                'hallazgos' => 'Lote fuera de norma',
            ])
            ->assertRedirect(route('admin.inspecciones_tecnicas.index'))
            ->assertSessionHas('success', 'Inspección técnica actualizada correctamente.');

        $this->assertDatabaseHas('inspecciones_tecnicas', [
            'id' => $inspeccion->id,
            'fecha' => '2026-11-27',
            'resultado' => 'rechazado',
            'hallazgos' => 'Lote fuera de norma',
        ]);
        $this->assertStringContainsString('Rechazado', $producto->fresh()->ultimaInspeccionTecnica->resumen());
    }

    public function test_deleting_latest_inspection_restores_previous_summary(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create();
        $anterior = InspeccionTecnica::factory()->for($producto)->create([
            'fecha' => '2026-11-20',
            'resultado' => 'aprobado',
            'hallazgos' => 'Sin hallazgos previos',
        ]);
        $reciente = InspeccionTecnica::factory()->for($producto)->create([
            'fecha' => '2026-11-28',
            'resultado' => 'observado',
            'hallazgos' => 'Revisar empaque',
        ]);

        $this->actingAs($user)
            ->delete(route('admin.inspecciones_tecnicas.destroy', $reciente))
            ->assertRedirect(route('admin.inspecciones_tecnicas.index'))
            ->assertSessionHas('success', 'Inspección técnica eliminada correctamente.');

        $this->assertDatabaseMissing('inspecciones_tecnicas', ['id' => $reciente->id]);
        $this->assertDatabaseHas('inspecciones_tecnicas', ['id' => $anterior->id]);
        $this->assertStringContainsString('Sin hallazgos previos', $producto->fresh()->ultimaInspeccionTecnica->resumen());
    }

    public function test_search_filters_inspections_by_product(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create(['codigo_producto' => 'MED-BUSCAR']);
        $otro = Producto::factory()->create(['codigo_producto' => 'MED-OTRO']);
        InspeccionTecnica::factory()->for($producto)->create(['hallazgos' => 'Producto buscado']);
        InspeccionTecnica::factory()->for($otro)->create(['hallazgos' => 'Otro producto']);

        $this->actingAs($user)
            ->get(route('admin.inspecciones_tecnicas.index', ['search' => 'MED-BUSCAR']))
            ->assertOk()
            ->assertSee('MED-BUSCAR')
            ->assertDontSee('fw-semibold text-break">MED-OTRO', false)
            ->assertSee('value="MED-BUSCAR"', false);
    }

    public function test_inspection_seeder_is_idempotent(): void
    {
        $codes = ['MED-001', 'MED-003', 'SUP-001', 'DER-001'];
        foreach ($codes as $code) {
            Producto::factory()->create(['codigo_producto' => $code]);
        }

        $this->seed(InspeccionTecnicaSeeder::class);
        $this->seed(InspeccionTecnicaSeeder::class);

        $this->assertDatabaseCount('inspecciones_tecnicas', count($codes));
        $this->assertDatabaseHas('inspecciones_tecnicas', [
            'resultado' => 'observado',
            'hallazgos' => 'Se recomienda verificar la fecha de vencimiento del siguiente lote.',
        ]);
    }

    public function test_product_relation_returns_latest_inspection(): void
    {
        $producto = Producto::factory()->create();
        InspeccionTecnica::factory()->for($producto)->create([
            'fecha' => '2026-11-20',
            'hallazgos' => 'Inspección antigua',
        ]);
        $reciente = InspeccionTecnica::factory()->for($producto)->create([
            'fecha' => '2026-11-28',
            'hallazgos' => 'Inspección reciente',
        ]);

        $this->assertSame($reciente->id, $producto->ultimaInspeccionTecnica->id);
        $this->assertCount(2, $producto->inspeccionesTecnicas);
    }

    public function test_summary_falls_back_for_an_unknown_result(): void
    {
        $producto = Producto::factory()->create();
        $inspeccion = InspeccionTecnica::query()->create([
            'producto_id' => $producto->id,
            'fecha' => '2026-11-28',
            'inspector' => 'Inspector de prueba',
            'resultado' => 'desconocido',
            'hallazgos' => 'Observación heredada',
        ]);

        $this->assertStringStartsWith('Desconocido:', $inspeccion->resumen());
    }
}
