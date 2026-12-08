<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Services\CatalogoCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Configuracion::factory()->create();
    }

    public function test_home_catalogo_muestra_categorias_productos_precios_y_sin_n_mas_uno(): void
    {
        $cat = Categoria::factory()->create([
            'nombre' => 'Escabeches',
            'slug' => 'escabeches',
            'nota' => '350cc',
            'orden' => 1,
        ]);

        $prod = Producto::factory()->create([
            'categoria_id' => $cat->id,
            'nombre' => 'Escabeche de legumbres',
            'slug' => 'escabeche-de-legumbres',
            'orden' => 1,
        ]);

        Presentacion::factory()->create([
            'producto_id' => $prod->id,
            'nombre' => 'Único',
            'precio' => 7000,
            'orden' => 1,
        ]);

        app(CatalogoCacheService::class)->limpiar();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('La Olla Vegana by Ceci')
            ->assertSee('Escabeches')
            ->assertSee('350cc')
            ->assertSee('Escabeche de legumbres')
            ->assertSee('$7.000')
            ->assertSee('property="og:title"', false);

        // Segunda llamada debe servirse desde caché con 0 queries de catálogo
        DB::flushQueryLog();
        $this->get('/')->assertOk();
        $this->assertLessThanOrEqual(1, count(DB::getQueryLog()));
    }

    public function test_producto_agotado_se_muestra_como_agotado(): void
    {
        $cat = Categoria::factory()->create(['nombre' => 'Pizzas', 'slug' => 'pizzas']);
        $prod = Producto::factory()->agotado()->create([
            'categoria_id' => $cat->id,
            'nombre' => 'Pizza especial',
            'slug' => 'pizza-especial',
        ]);
        Presentacion::factory()->create([
            'producto_id' => $prod->id,
            'nombre' => 'Único',
            'precio' => 13000,
        ]);

        app(CatalogoCacheService::class)->limpiar();

        $this->get('/')
            ->assertOk()
            ->assertSee('Pizza especial')
            ->assertSee('Agotado');
    }

    public function test_pagina_detalle_producto_tiene_open_graph_y_presentaciones(): void
    {
        $cat = Categoria::factory()->create(['nombre' => 'Milanesas', 'slug' => 'milanesas']);
        $prod = Producto::factory()->create([
            'categoria_id' => $cat->id,
            'nombre' => 'Milanesas de soja',
            'slug' => 'milanesas-de-soja',
        ]);
        Presentacion::factory()->create(['producto_id' => $prod->id, 'nombre' => 'Docena', 'precio' => 10000, 'orden' => 1]);
        Presentacion::factory()->create(['producto_id' => $prod->id, 'nombre' => '1/2 docena', 'precio' => 5500, 'orden' => 2]);

        $this->get('/producto/milanesas-de-soja')
            ->assertOk()
            ->assertSee('Milanesas de soja')
            ->assertSee('Docena')
            ->assertSee('$10.000')
            ->assertSee('1/2 docena')
            ->assertSee('$5.500')
            ->assertSee('property="og:type" content="product"', false);

        $this->get('/producto/inexistente')->assertNotFound();
    }

    public function test_pagina_como_comprar_muestra_textos_de_configuracion(): void
    {
        $this->get('/como-comprar')
            ->assertOk()
            ->assertSee('Cómo comprar, envíos y horarios')
            ->assertSee('Envíos y retiros');
    }
}
