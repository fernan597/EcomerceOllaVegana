<?php

namespace Tests\Feature;

use App\Models\CambioPrecio;
use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\User;
use App\Services\ActualizacionMasivaPreciosService;
use App\Services\CatalogoCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ActualizacionMasivaPreciosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Configuracion::factory()->create();
    }

    public function test_calcula_porcentaje_con_redondeo_a_50_y_100(): void
    {
        $service = app(ActualizacionMasivaPreciosService::class);

        // 10.500 + 10% = 11.550 -> redondeo 100 => 11.600 | redondeo 50 => 11.550
        $this->assertSame(11600, $service->calcularNuevoPrecio(10500, 10, 100));
        $this->assertSame(11550, $service->calcularNuevoPrecio(10500, 10, 50));

        // 6.500 - 10% = 5.850 -> redondeo 100 => 5.900 | redondeo 50 => 5.850
        $this->assertSame(5900, $service->calcularNuevoPrecio(6500, -10, 100));
        $this->assertSame(5850, $service->calcularNuevoPrecio(6500, -10, 50));
    }

    public function test_actualiza_por_categoria_registra_cambio_e_invalida_cache(): void
    {
        $admin = User::factory()->create();
        $catEmpanadas = Categoria::factory()->create(['nombre' => 'Empanadas']);
        $catPizzas = Categoria::factory()->create(['nombre' => 'Pizzas']);

        $emp = Producto::factory()->create(['categoria_id' => $catEmpanadas->id, 'nombre' => 'Empanadas de verduras']);
        $presEmp = Presentacion::factory()->create(['producto_id' => $emp->id, 'nombre' => 'Docena', 'precio' => 10000]);

        $pizza = Producto::factory()->create(['categoria_id' => $catPizzas->id, 'nombre' => 'Pizza común']);
        $presPizza = Presentacion::factory()->create(['producto_id' => $pizza->id, 'nombre' => 'Único', 'precio' => 10500]);

        // Precargamos la caché del catálogo para comprobar invalidación
        app(CatalogoCacheService::class)->obtenerCategoriasConProductos();
        $this->assertTrue(Cache::has(CatalogoCacheService::CACHE_KEY));

        $service = app(ActualizacionMasivaPreciosService::class);

        // Vista previa no modifica BD
        $preview = $service->previsualizar($catEmpanadas->id, null, 10, 100);
        $this->assertCount(1, $preview);
        $this->assertSame(11000, $preview->first()['precio_nuevo']);
        $this->assertSame(10000, $presEmp->fresh()->precio);

        // Aplicar cambio
        $cambio = $service->aplicar($catEmpanadas->id, null, 10, 100, $admin->id);

        $this->assertInstanceOf(CambioPrecio::class, $cambio);
        $this->assertSame(11000, $presEmp->fresh()->precio);
        $this->assertSame(10500, $presPizza->fresh()->precio); // otra categoría intacta
        $this->assertFalse(Cache::has(CatalogoCacheService::CACHE_KEY));

        $this->assertDatabaseHas('cambios_precio', [
            'categoria_id' => $catEmpanadas->id,
            'porcentaje' => 10,
            'redondeo' => 100,
            'presentaciones_afectadas' => 1,
            'user_id' => $admin->id,
        ]);
    }

    public function test_actualiza_presentaciones_seleccionadas_y_paginas_filament_cargan_ok(): void
    {
        $admin = User::factory()->create();
        $cat = Categoria::factory()->create();
        $prod = Producto::factory()->create(['categoria_id' => $cat->id]);
        $p1 = Presentacion::factory()->create(['producto_id' => $prod->id, 'nombre' => 'Docena', 'precio' => 12000]);
        $p2 = Presentacion::factory()->create(['producto_id' => $prod->id, 'nombre' => '1/2 docena', 'precio' => 6500]);

        app(ActualizacionMasivaPreciosService::class)->aplicar(null, [$p2->id], 10, 50, $admin->id);

        $this->assertSame(12000, $p1->fresh()->precio);
        $this->assertSame(7150, $p2->fresh()->precio);

        $this->actingAs($admin)->get('/admin/actualizar-precios')
            ->assertOk()
            ->assertSee('Actualización masiva de precios')
            ->assertSee('Historial de actualizaciones masivas');

        $this->actingAs($admin)->get('/admin/presentaciones')
            ->assertOk()
            ->assertSee('Presentaciones');
    }

    public function test_rechaza_aplicar_sin_categoria_ni_seleccion_ni_bandera_todas(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        app(ActualizacionMasivaPreciosService::class)->aplicar(null, [], 10, 100, null, aplicarATodas: false);
    }
}
