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
            $direccion = $this->unaLinea((string) $pedido->direccion);
            $lineas[] = $direccion !== ''
                ? "Entrega: Envío a coordinar – {$direccion}"
                : 'Entrega: Envío a coordinar';
        }

        if ($pedido->fecha_entrega_estimada !== null) {
            $lineas[] = 'Fecha estimada: ' . $pedido->fecha_entrega_estimada->format('d/m/Y');
        }

        $lineas[] = 'Nombre: ' . $this->unaLinea((string) $pedido->nombre_cliente);

        $notas = $this->unaLinea((string) $pedido->notas);
        if ($notas !== '') {
            $lineas[] = 'Notas: ' . $notas;
        }

        return implode("\n", $lineas);
    }

    protected function unaLinea(string $texto): string
    {
        return trim((string) preg_replace('/[\r\n]+/', ' ', $texto));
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
