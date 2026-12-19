<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\Pedido;
use App\Models\Presentacion;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrearPedidoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Configuracion::factory()->create([
            'whatsapp' => '5492625514696',
            'pedido_minimo' => null,
        ]);
    }

    public function test_crea_pedido_recalculando_precios_desde_bd_y_guardando_snapshots(): void
    {
        $categoria = Categoria::factory()->create(['nombre' => 'Milanesas']);
        $producto = Producto::factory()->create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Milanesas de soja',
            'disponible' => true,
        ]);
        $docena = Presentacion::factory()->create([
            'producto_id' => $producto->id,
            'nombre' => 'Docena',
            'precio' => 10000,
            'disponible' => true,
        ]);
        $media = Presentacion::factory()->create([
            'producto_id' => $producto->id,
            'nombre' => '1/2 docena',
            'precio' => 5500,
            'disponible' => true,
        ]);

        // Enviamos intencionalmente precios falsos desde el cliente para verificar que se ignoran
        $response = $this->post(route('checkout.store'), [
            'nombre_cliente' => 'Sofía Gómez',
            'telefono' => '2625501234',
            'tipo_entrega' => Pedido::ENTREGA_ENVIO,
            'direccion' => 'Belgrano 450',
            'notas' => 'Tocar timbre 2',
            'items' => [
                [
                    'producto_id' => $producto->id,
                    'presentacion_id' => $docena->id,
                    'cantidad' => 2,
                    'precio' => 1, // manipulado
                ],
                [
                    'producto_id' => $producto->id,
                    'presentacion_id' => $media->id,
                    'cantidad' => 1,
                    'precio' => 1, // manipulado
                ],
            ],
        ]);

        $pedido = Pedido::query()->with('items')->first();
        $this->assertNotNull($pedido);
        $response->assertRedirect(route('pedidos.enviado', $pedido->codigo));

        // 2 * 10000 + 1 * 5500 = 25500 (nunca los precios manipulados)
        $this->assertSame(25500, $pedido->total);
        $this->assertSame(Pedido::ESTADO_NUEVO, $pedido->estado);
        $this->assertCount(2, $pedido->items);

        $this->assertDatabaseHas('pedido_items', [
            'pedido_id' => $pedido->id,
            'nombre_producto_snapshot' => 'Milanesas de soja',
            'nombre_presentacion_snapshot' => 'Docena',
            'precio_snapshot' => 10000,
            'cantidad' => 2,
            'subtotal' => 20000,
        ]);

        $this->assertDatabaseHas('pedido_items', [
            'pedido_id' => $pedido->id,
            'nombre_producto_snapshot' => 'Milanesas de soja',
            'nombre_presentacion_snapshot' => '1/2 docena',
            'precio_snapshot' => 5500,
            'cantidad' => 1,
            'subtotal' => 5500,
        ]);

        // La pantalla de confirmación en la misma sesión muestra el botón de WhatsApp
        $this->get(route('pedidos.enviado', $pedido->codigo))
            ->assertOk()
            ->assertSee($pedido->codigo)
            ->assertSee('$25.500')
            ->assertSee('https://wa.me/5492625514696?text=', false);
    }

    public function test_rechaza_producto_o_presentacion_agotados(): void
    {
        $categoria = Categoria::factory()->create();
        $productoAgotado = Producto::factory()->agotado()->create(['categoria_id' => $categoria->id]);
        $pres1 = Presentacion::factory()->create(['producto_id' => $productoAgotado->id, 'precio' => 10000]);

        $this->post(route('checkout.store'), [
            'nombre_cliente' => 'Juan',
            'telefono' => '2625511111',
            'tipo_entrega' => Pedido::ENTREGA_RETIRO,
            'items' => [
                ['producto_id' => $productoAgotado->id, 'presentacion_id' => $pres1->id, 'cantidad' => 1],
            ],
        ])->assertSessionHasErrors('items');

        $productoOk = Producto::factory()->create(['categoria_id' => $categoria->id, 'disponible' => true]);
        $presAgotada = Presentacion::factory()->agotada()->create(['producto_id' => $productoOk->id, 'precio' => 9000]);

        $this->post(route('checkout.store'), [
            'nombre_cliente' => 'Juan',
            'telefono' => '2625511111',
            'tipo_entrega' => Pedido::ENTREGA_RETIRO,
            'items' => [
                ['producto_id' => $productoOk->id, 'presentacion_id' => $presAgotada->id, 'cantidad' => 1],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_valida_datos_obligatorios_y_direccion_si_es_envio(): void
    {
        $categoria = Categoria::factory()->create();
        $producto = Producto::factory()->create(['categoria_id' => $categoria->id]);
        $pres = Presentacion::factory()->create(['producto_id' => $producto->id, 'precio' => 10000]);

        // Falta dirección cuando es envío
        $this->post(route('checkout.store'), [
            'nombre_cliente' => 'Ana',
            'telefono' => '2625500000',
            'tipo_entrega' => Pedido::ENTREGA_ENVIO,
            'direccion' => '',
            'items' => [
                ['producto_id' => $producto->id, 'presentacion_id' => $pres->id, 'cantidad' => 1],
            ],
        ])->assertSessionHasErrors('direccion');

        // Falta nombre, teléfono e ítems
        $this->post(route('checkout.store'), [
            'tipo_entrega' => Pedido::ENTREGA_RETIRO,
            'items' => [],
        ])->assertSessionHasErrors(['nombre_cliente', 'telefono', 'items']);

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_respeta_pedido_minimo_cuando_esta_configurado(): void
    {
        Configuracion::query()->first()->update(['pedido_minimo' => 15000]);
        Configuracion::limpiarCache();

        $categoria = Categoria::factory()->create();
        $producto = Producto::factory()->create(['categoria_id' => $categoria->id]);
        $pres = Presentacion::factory()->create(['producto_id' => $producto->id, 'precio' => 6000]);

        $this->post(route('checkout.store'), [
            'nombre_cliente' => 'Ana',
            'telefono' => '2625500000',
            'tipo_entrega' => Pedido::ENTREGA_RETIRO,
            'items' => [
                ['producto_id' => $producto->id, 'presentacion_id' => $pres->id, 'cantidad' => 2], // 12.000 < 15.000
            ],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_pantalla_confirmacion_no_expone_datos_personales_a_otra_sesion(): void
    {
        $pedido = Pedido::factory()->create([
            'nombre_cliente' => 'Cliente Privado',
            'direccion' => 'Calle Secreta 999',
            'tipo_entrega' => Pedido::ENTREGA_ENVIO,
            'total' => 12000,
        ]);

        $this->get(route('pedidos.enviado', $pedido->codigo))
            ->assertOk()
            ->assertSee($pedido->codigo)
            ->assertDontSee('Calle Secreta 999')
            ->assertDontSee('Cliente Privado');
    }

    public function test_mensajes_de_validacion_max_salen_en_espanol(): void
    {
        $categoria = Categoria::factory()->create();
        $producto = Producto::factory()->create(['categoria_id' => $categoria->id]);
        $pres = Presentacion::factory()->create(['producto_id' => $producto->id, 'precio' => 5000]);

        $response = $this->post(route('checkout.store'), [
            'nombre_cliente' => str_repeat('a', 130),
            'telefono' => '2625 51-4696',
            'tipo_entrega' => Pedido::ENTREGA_RETIRO,
            'items' => [
                ['producto_id' => $producto->id, 'presentacion_id' => $pres->id, 'cantidad' => 1],
            ],
        ]);

        $response->assertSessionHasErrors('nombre_cliente');
        $mensaje = session('errors')->first('nombre_cliente');
        $this->assertStringNotContainsString('validation.max', $mensaje);
        $this->assertStringContainsString('120 caracteres', $mensaje);
    }

    public function test_crea_pedido_con_fecha_estimada_valida_a_partir_de_3_dias(): void
    {
        $categoria = Categoria::factory()->create();
        $producto = Producto::factory()->create(['categoria_id' => $categoria->id]);
        $pres = Presentacion::factory()->create(['producto_id' => $producto->id, 'precio' => 8000]);

        $fechaValida = Pedido::fechaMinimaEntrega()->toDateString();

        $response = $this->post(route('checkout.store'), [
            'nombre_cliente' => 'Ana Pérez',
            'telefono' => '2625 51-4696',
            'tipo_entrega' => Pedido::ENTREGA_RETIRO,
            'fecha_entrega_estimada' => $fechaValida,
            'items' => [
                ['producto_id' => $producto->id, 'presentacion_id' => $pres->id, 'cantidad' => 1],
            ],
        ]);

        $pedido = Pedido::query()->first();
        $this->assertNotNull($pedido);
        $response->assertRedirect(route('pedidos.enviado', $pedido->codigo));
        $this->assertSame($fechaValida, $pedido->fecha_entrega_estimada?->toDateString());

        $this->get(route('pedidos.enviado', $pedido->codigo))
            ->assertOk()
            ->assertSee($pedido->fecha_entrega_estimada->format('d/m/Y'));
    }

    public function test_rechaza_fecha_estimada_menor_a_3_dias_o_mayor_a_60_dias(): void
    {
        $categoria = Categoria::factory()->create();
        $producto = Producto::factory()->create(['categoria_id' => $categoria->id]);
        $pres = Presentacion::factory()->create(['producto_id' => $producto->id, 'precio' => 8000]);

        $fechaMuyPronto = Pedido::fechaMinimaEntrega()->subDay()->toDateString();
        $this->post(route('checkout.store'), [
            'nombre_cliente' => 'Ana Pérez',
            'telefono' => '2625 51-4696',
            'tipo_entrega' => Pedido::ENTREGA_ENVIO,
            'direccion' => 'Av. Mitre 100',
            'fecha_entrega_estimada' => $fechaMuyPronto,
            'items' => [
                ['producto_id' => $producto->id, 'presentacion_id' => $pres->id, 'cantidad' => 1],
            ],
        ])->assertSessionHasErrors('fecha_entrega_estimada');

        $fechaMuyLejana = Pedido::fechaMaximaEntrega()->addDay()->toDateString();
        $this->post(route('checkout.store'), [
            'nombre_cliente' => 'Ana Pérez',
            'telefono' => '2625 51-4696',
            'tipo_entrega' => Pedido::ENTREGA_RETIRO,
            'fecha_entrega_estimada' => $fechaMuyLejana,
            'items' => [
                ['producto_id' => $producto->id, 'presentacion_id' => $pres->id, 'cantidad' => 1],
            ],
        ])->assertSessionHasErrors('fecha_entrega_estimada');

        $this->assertDatabaseCount('pedidos', 0);
    }
}
