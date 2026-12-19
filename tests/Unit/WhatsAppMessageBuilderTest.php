<?php

namespace Tests\Unit;

use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Services\WhatsAppMessageBuilder;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class WhatsAppMessageBuilderTest extends TestCase
{
    public function test_construye_mensaje_exacto_con_envio_y_notas(): void
    {
        $pedido = new Pedido([
            'codigo' => 'OV-7K4M',
            'nombre_cliente' => 'Martina López',
            'telefono' => '5492625511111',
            'tipo_entrega' => Pedido::ENTREGA_ENVIO,
            'direccion' => 'Av. San Martín 123',
            'notas' => 'Timbre 2B',
            'total' => 30500,
            'estado' => Pedido::ESTADO_NUEVO,
        ]);

        $pedido->setRelation('items', new Collection([
            new PedidoItem([
                'nombre_producto_snapshot' => 'Milanesas de soja',
                'nombre_presentacion_snapshot' => 'Docena',
                'precio_snapshot' => 10000,
                'cantidad' => 2,
                'subtotal' => 20000,
            ]),
            new PedidoItem([
                'nombre_producto_snapshot' => 'Pizza común',
                'nombre_presentacion_snapshot' => 'Único',
                'precio_snapshot' => 10500,
                'cantidad' => 1,
                'subtotal' => 10500,
            ]),
        ]));

        $builder = new WhatsAppMessageBuilder();
        $mensaje = $builder->construirMensaje($pedido);

        $esperado = implode("\n", [
            'Hola! Quiero hacer un pedido (#OV-7K4M)',
            '• 2x Milanesas de soja (Docena) – $20.000',
            '• 1x Pizza común (Único) – $10.500',
            'Total productos: $30.500',
            'Entrega: Envío a coordinar – Av. San Martín 123',
            'Nombre: Martina López',
            'Notas: Timbre 2B',
        ]);

        $this->assertSame($esperado, $mensaje);
    }

    public function test_construye_mensaje_con_retiro_y_sin_notas(): void
    {
        $pedido = new Pedido([
            'codigo' => 'OV-9P2Q',
            'nombre_cliente' => 'Lucas',
            'telefono' => '2625500000',
            'tipo_entrega' => Pedido::ENTREGA_RETIRO,
            'direccion' => null,
            'notas' => null,
            'total' => 15000,
            'estado' => Pedido::ESTADO_NUEVO,
        ]);

        $pedido->setRelation('items', new Collection([
            new PedidoItem([
                'nombre_producto_snapshot' => 'Parrillada',
                'nombre_presentacion_snapshot' => 'Único',
                'precio_snapshot' => 15000,
                'cantidad' => 1,
                'subtotal' => 15000,
            ]),
        ]));

        $builder = new WhatsAppMessageBuilder();
        $mensaje = $builder->construirMensaje($pedido);

        $this->assertStringContainsString('Entrega: Retiro', $mensaje);
        $this->assertStringNotContainsString('Fecha estimada:', $mensaje);
        $this->assertStringNotContainsString('Notas:', $mensaje);
        $this->assertStringNotContainsString('Envío a coordinar', $mensaje);
    }

    public function test_incluye_fecha_estimada_en_mensaje_de_whatsapp_cuando_esta_definida(): void
    {
        $pedido = new Pedido([
            'codigo' => 'OV-3D9X',
            'nombre_cliente' => 'Camila',
            'telefono' => '2625500000',
            'tipo_entrega' => Pedido::ENTREGA_RETIRO,
            'fecha_entrega_estimada' => '2026-12-20',
            'total' => 15000,
            'estado' => Pedido::ESTADO_NUEVO,
        ]);

        $pedido->setRelation('items', new Collection([
            new PedidoItem([
                'nombre_producto_snapshot' => 'Parrillada',
                'nombre_presentacion_snapshot' => 'Único',
                'precio_snapshot' => 15000,
                'cantidad' => 1,
                'subtotal' => 15000,
            ]),
        ]));

        $builder = new WhatsAppMessageBuilder();
        $mensaje = $builder->construirMensaje($pedido);

        $this->assertStringContainsString("Entrega: Retiro\nFecha estimada: 20/12/2026\nNombre: Camila", $mensaje);
    }

    public function test_construye_url_de_whatsapp_codificada_con_urlencode(): void
    {
        $pedido = new Pedido([
            'codigo' => 'OV-AB12',
            'nombre_cliente' => 'Ceci Test',
            'telefono' => '2625514696',
            'tipo_entrega' => Pedido::ENTREGA_RETIRO,
            'total' => 6000,
        ]);

        $pedido->setRelation('items', new Collection([
            new PedidoItem([
                'nombre_producto_snapshot' => 'Humus de garbanzos',
                'nombre_presentacion_snapshot' => 'Único',
                'precio_snapshot' => 6000,
                'cantidad' => 1,
                'subtotal' => 6000,
            ]),
        ]));

        $builder = new WhatsAppMessageBuilder();
        $url = $builder->construirUrl($pedido, '+54 9 2625 51-4696');

        $this->assertStringStartsWith('https://wa.me/5492625514696?text=', $url);
        $this->assertSame(
            'https://wa.me/5492625514696?text=' . urlencode($builder->construirMensaje($pedido)),
            $url
        );
    }

    public function test_normaliza_telefonos_argentinos_para_whatsapp(): void
    {
        $this->assertSame('5492625514696', normalizar_telefono_argentina('2625 51-4696'));
        $this->assertSame('5492625514696', normalizar_telefono_argentina('02625 15-514696'));
        $this->assertSame('5492625514696', normalizar_telefono_argentina('+54 9 2625 51-4696'));
        $this->assertSame('5492625514696', normalizar_telefono_argentina('54 2625 514696'));
        $this->assertSame('', normalizar_telefono_argentina('abc'));
        $this->assertSame('', whatsapp_url('', 'Hola', usarFallbackNegocio: false));
    }
}
