<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\Pedido;

class WhatsAppMessageBuilder
{
    /**
     * Construye el texto del pedido para enviar por WhatsApp.
     */
    public function construirMensaje(Pedido $pedido): string
    {
        $pedido->loadMissing('items');

        $lineas = [
            "Hola! Quiero hacer un pedido (#{$pedido->codigo})",
        ];

        foreach ($pedido->items as $item) {
            $subtotalFormateado = formato_ars($item->subtotal);
            $lineas[] = "• {$item->cantidad}x {$item->nombre_producto_snapshot} ({$item->nombre_presentacion_snapshot}) – {$subtotalFormateado}";
        }

        $lineas[] = 'Total productos: ' . formato_ars($pedido->total);

        if ($pedido->tipo_entrega === Pedido::ENTREGA_RETIRO) {
            $lineas[] = 'Entrega: Retiro';
        } else {
            $direccion = trim((string) $pedido->direccion);
            $lineas[] = $direccion !== ''
                ? "Entrega: Envío a coordinar – {$direccion}"
                : 'Entrega: Envío a coordinar';
        }

        $lineas[] = 'Nombre: ' . trim((string) $pedido->nombre_cliente);

        $notas = trim((string) $pedido->notas);
        if ($notas !== '') {
            $lineas[] = 'Notas: ' . $notas;
        }

        return implode("\n", $lineas);
    }

    /**
     * Genera la URL final https://wa.me/<numero>?text=<urlencode(mensaje)>.
     */
    public function construirUrl(Pedido $pedido, ?string $numeroWhatsapp = null): string
    {
        $numero = $numeroWhatsapp !== null
            ? limpiar_telefono_whatsapp($numeroWhatsapp)
            : Configuracion::actual()->whatsappEfectivo();

        return whatsapp_url($numero, $this->construirMensaje($pedido));
    }
}
