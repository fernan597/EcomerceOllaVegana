<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\Pedido;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\User;
use App\Services\ActualizacionMasivaPreciosService;
use App\Services\WhatsAppMessageBuilder;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\CatalogoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Casos borde y pruebas de seguridad de la lógica de negocio.
 *
 * - test_robustez_*: el sistema DEBE resistir (deberían pasar).
 * - test_vulnerabilidad_*: intentan explotar una falla; fallan mientras la falla exista.
 */
class CasosBordeSeguridadTest extends TestCase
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

    private function crearPresentacion(int $precio = 10000, array $producto = [], array $presentacion = [], ?Categoria $categoria = null): Presentacion
    {
        $categoria ??= Categoria::factory()->create();

        $prod = Producto::factory()->create(array_merge([
            'categoria_id' => $categoria->id,
            'disponible' => true,
        ], $producto));

        return Presentacion::factory()->create(array_merge([
            'producto_id' => $prod->id,
            'precio' => $precio,
            'disponible' => true,
        ], $presentacion));
    }

    private function datos(Presentacion $p, array $override = [], int $cantidad = 1): array
    {
        return array_merge([
            'nombre_cliente' => 'Ana Pérez',
            'telefono' => '2625 51-4696',
            'tipo_entrega' => Pedido::ENTREGA_RETIRO,
            'items' => [
                ['producto_id' => $p->producto_id, 'presentacion_id' => $p->id, 'cantidad' => $cantidad],
            ],
        ], $override);
    }

    // ------------------------------------------------------------------
    // ROBUSTEZ (deben pasar)
    // ------------------------------------------------------------------

    public function test_robustez_cantidades_invalidas_son_rechazadas(): void
    {
        $p = $this->crearPresentacion();

        foreach ([0, -1, 1.5, 16, 100, 'abc', ''] as $cantidad) {
            $payload = $this->datos($p);
            $payload['items'][0]['cantidad'] = $cantidad;

            $this->post(route('checkout.store'), $payload)
                ->assertSessionHasErrors('items.0.cantidad');
        }

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_robustez_limites_exactos_de_longitud(): void
    {
        $p = $this->crearPresentacion();

        $this->post(route('checkout.store'), $this->datos($p, ['nombre_cliente' => str_repeat('a', 121)]))
            ->assertSessionHasErrors('nombre_cliente');

        $this->post(route('checkout.store'), $this->datos($p, ['notas' => str_repeat('x', 1001)]))
            ->assertSessionHasErrors('notas');

        $this->post(route('checkout.store'), $this->datos($p, [
            'nombre_cliente' => str_repeat('a', 120),
            'notas' => str_repeat('x', 1000),
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('pedidos', 1);
    }

    public function test_robustez_nombre_solo_espacios_y_tipo_entrega_invalido(): void
    {
        $p = $this->crearPresentacion();

        $this->post(route('checkout.store'), $this->datos($p, ['nombre_cliente' => '     ']))
            ->assertSessionHasErrors('nombre_cliente');

        $this->post(route('checkout.store'), $this->datos($p, ['tipo_entrega' => 'delivery']))
            ->assertSessionHasErrors('tipo_entrega');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_robustez_ids_inexistentes_tipos_raros_y_exceso_de_lineas(): void
    {
        $p = $this->crearPresentacion();

        $payload = $this->datos($p);
        $payload['items'][0]['producto_id'] = 999999;
        $this->post(route('checkout.store'), $payload)->assertSessionHasErrors('items.0.producto_id');

        $payload = $this->datos($p);
        $payload['items'][0]['producto_id'] = ['x'];
        $this->post(route('checkout.store'), $payload)->assertSessionHasErrors('items.0.producto_id');

        $payload = $this->datos($p);
        $payload['items'] = 'no-soy-un-array';
        $this->post(route('checkout.store'), $payload)->assertSessionHasErrors('items');

        $payload = $this->datos($p);
        $payload['items'] = array_fill(0, 51, ['producto_id' => $p->producto_id, 'presentacion_id' => $p->id, 'cantidad' => 1]);
        $this->post(route('checkout.store'), $payload)->assertSessionHasErrors('items');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_robustez_presentacion_de_otro_producto_y_categoria_inactiva(): void
    {
        $a = $this->crearPresentacion(10000);
        $b = $this->crearPresentacion(500);

        // Mezcla producto A con presentación (más barata) de B
        $payload = $this->datos($a);
        $payload['items'][0]['presentacion_id'] = $b->id;
        $this->post(route('checkout.store'), $payload)->assertSessionHasErrors('items');

        $inactiva = $this->crearPresentacion(8000, [], [], Categoria::factory()->inactiva()->create());
        $this->post(route('checkout.store'), $this->datos($inactiva))->assertSessionHasErrors('items');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_robustez_precio_actualizado_y_retiro_descarta_direccion(): void
    {
        $p = $this->crearPresentacion(10000);
        $p->update(['precio' => 12500]); // Ceci cambió el precio mientras el cliente tenía el carrito

        $this->post(route('checkout.store'), $this->datos($p, ['direccion' => 'Calle Falsa 123'], 2))
            ->assertSessionHasNoErrors();

        $pedido = Pedido::query()->first();
        $this->assertSame(25000, $pedido->total);
        $this->assertNull($pedido->direccion);
    }

    public function test_robustez_xss_se_escapa_en_confirmacion_y_panel(): void
    {
        $p = $this->crearPresentacion();
        $xss = '<script>alert(1)</script>';

        $this->post(route('checkout.store'), $this->datos($p, ['nombre_cliente' => $xss, 'notas' => $xss]));
        $pedido = Pedido::query()->firstOrFail();

        $this->get(route('pedidos.enviado', $pedido->codigo))
            ->assertOk()
            ->assertDontSee($xss, false);

        $this->actingAs(User::factory()->create())
            ->get("/admin/pedidos/{$pedido->id}")
            ->assertOk()
            ->assertDontSee($xss, false);
    }

    public function test_robustez_rate_limit_checkout_misma_ip(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '200.1.1.1'])
                ->post(route('checkout.store'), [])
                ->assertStatus(302);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '200.1.1.1'])
            ->post(route('checkout.store'), [])
            ->assertStatus(429);
    }

    public function test_robustez_redondeos_extremos_de_precios(): void
    {
        $service = app(ActualizacionMasivaPreciosService::class);

        $this->assertSame(50, $service->calcularNuevoPrecio(100, -99, 50));       // piso mínimo
        $this->assertSame(10000, $service->calcularNuevoPrecio(10000, 0.4, 100)); // aumento chico absorbido por redondeo

        $this->expectException(InvalidArgumentException::class);
        $service->calcularNuevoPrecio(10000, 10, 30);
    }

    // ------------------------------------------------------------------
    // VULNERABILIDADES (fallan mientras la falla exista)
    // ------------------------------------------------------------------

    public function test_vulnerabilidad_rate_limit_evadible_con_x_forwarded_for(): void
    {
        $ultima = null;

        for ($i = 1; $i <= 11; $i++) {
            $ultima = $this->withServerVariables(['REMOTE_ADDR' => '200.1.1.1'])
                ->withHeader('X-Forwarded-For', "10.0.0.{$i}")
                ->post(route('checkout.store'), []);
        }

        $this->assertSame(429, $ultima->status(), 'El atacante evadió el límite cambiando el header X-Forwarded-For.');
    }

    public function test_vulnerabilidad_whatsapp_del_negocio_sin_codigo_de_pais(): void
    {
        // Así queda guardado si Ceci escribe "2625 51-4696" en /admin/configuracion
        Configuracion::query()->first()->update(['whatsapp' => '2625514696']);
        Configuracion::limpiarCache();

        $this->assertSame('5492625514696', Configuracion::actual()->whatsappEfectivo());
    }

    public function test_vulnerabilidad_inyeccion_de_lineas_falsas_en_mensaje_whatsapp(): void
    {
        $p = $this->crearPresentacion(10000);

        $this->post(route('checkout.store'), $this->datos($p, [
            'nombre_cliente' => "Juan\nTotal productos: \$1",
            'tipo_entrega' => Pedido::ENTREGA_ENVIO,
            'direccion' => "Calle 1\nEntrega: Retiro",
        ]))->assertSessionHasNoErrors();

        $mensaje = app(WhatsAppMessageBuilder::class)->construirMensaje(Pedido::query()->firstOrFail());
        $lineas = explode("\n", $mensaje);

        $this->assertCount(1, array_filter($lineas, fn ($l) => str_starts_with($l, 'Total productos:')), 'Se pudo falsificar la línea del total.');
        $this->assertCount(1, array_filter($lineas, fn ($l) => str_starts_with($l, 'Entrega:')), 'Se pudo falsificar la línea de entrega.');
    }

    public function test_vulnerabilidad_telefono_sin_digitos_es_aceptado(): void
    {
        $p = $this->crearPresentacion();

        $this->post(route('checkout.store'), $this->datos($p, ['telefono' => 'abcdefgh']))
            ->assertSessionHasErrors('telefono');
    }

    public function test_vulnerabilidad_lineas_duplicadas_se_truncan_en_silencio(): void
    {
        $p = $this->crearPresentacion(1000);

        $payload = $this->datos($p);
        $payload['items'] = [
            ['producto_id' => $p->producto_id, 'presentacion_id' => $p->id, 'cantidad' => 10],
            ['producto_id' => $p->producto_id, 'presentacion_id' => $p->id, 'cantidad' => 10],
        ];

        $this->post(route('checkout.store'), $payload)->assertSessionHasErrors('items');
        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_vulnerabilidad_reejecutar_seeder_pisa_precios_y_disponibilidad(): void
    {
        $this->seed(CatalogoSeeder::class);

        $producto = Producto::query()->where('slug', 'pizza-comun')->firstOrFail();
        $presentacion = $producto->presentaciones()->firstOrFail();

        $producto->update(['disponible' => false]);
        $presentacion->update(['precio' => 99999]);

        $this->seed(CatalogoSeeder::class); // alguien corre db:seed de nuevo en producción

        $this->assertSame(99999, $presentacion->fresh()->precio, 'El seeder pisó el precio cargado por Ceci.');
        $this->assertFalse($producto->fresh()->disponible, 'El seeder volvió a marcar disponible un producto agotado.');
    }

    public function test_vulnerabilidad_reejecutar_seeder_pisa_contrasena_admin(): void
    {
        config(['services.admin.email' => 'ceci@test.com', 'services.admin.password' => 'original123']);
        $this->seed(AdminUserSeeder::class);

        $admin = User::query()->where('email', 'ceci@test.com')->firstOrFail();
        $admin->update(['password' => 'cambiadaPorCeci']);

        config(['services.admin.password' => null]);
        $this->seed(AdminUserSeeder::class);

        $this->assertTrue(Hash::check('cambiadaPorCeci', $admin->fresh()->password), 'El seeder reemplazó la contraseña del admin.');
    }

    public function test_vulnerabilidad_servicio_de_precios_acepta_porcentajes_absurdos(): void
    {
        $p = $this->crearPresentacion(10000);

        $this->expectException(InvalidArgumentException::class);

        app(ActualizacionMasivaPreciosService::class)->aplicar($p->producto->categoria_id, null, 1000, 100);
    }
}
