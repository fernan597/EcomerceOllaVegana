<?php

namespace Tests\Feature;

use App\Models\Configuracion;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelPedidosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Configuracion::factory()->create();
    }

    public function test_dashboard_y_listado_de_pedidos_cargan_con_widgets_y_whatsapp(): void
    {
        $admin = User::factory()->create();

        $pedido = Pedido::factory()->create([
            'codigo' => 'OV-TEST',
            'nombre_cliente' => 'Carolina Pérez',
            'telefono' => '5492625599999',
            'tipo_entrega' => Pedido::ENTREGA_ENVIO,
            'direccion' => 'San Martín 321',
            'total' => 24000,
            'estado' => Pedido::ESTADO_NUEVO,
        ]);

        PedidoItem::factory()->create([
            'pedido_id' => $pedido->id,
            'nombre_producto_snapshot' => 'Milanesas de garbanzos',
            'nombre_presentacion_snapshot' => 'Docena',
            'precio_snapshot' => 12000,
            'cantidad' => 2,
            'subtotal' => 24000,
        ]);

        // Dashboard con widgets (Pedidos de hoy + Productos más pedidos)
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Pedidos de hoy')
            ->assertSee('Productos más pedidos')
            ->assertSee('Milanesas de garbanzos');

        // Listado de pedidos
        $this->actingAs($admin)
            ->get('/admin/pedidos')
            ->assertOk()
            ->assertSee('OV-TEST')
            ->assertSee('Carolina Pérez')
            ->assertSee('$24.000');

        // Vista detalle con botón Contactar por WhatsApp
        $this->actingAs($admin)
            ->get("/admin/pedidos/{$pedido->id}")
            ->assertOk()
            ->assertSee('OV-TEST')
            ->assertSee('Milanesas de garbanzos')
            ->assertSee('Contactar por WhatsApp')
            ->assertSee('https://wa.me/5492625599999?text=', false);
    }

    public function test_invitado_es_redirigido_al_login_del_panel(): void
    {
        $this->get('/admin/pedidos')->assertRedirect('/admin/login');
    }
}
