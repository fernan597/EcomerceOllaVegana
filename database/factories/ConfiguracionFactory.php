<?php

namespace Database\Factories;

use App\Models\Configuracion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Configuracion>
 */
class ConfiguracionFactory extends Factory
{
    protected $model = Configuracion::class;

    public function definition(): array
    {
        return [
            'nombre_negocio' => 'La Olla Vegana by Ceci',
            'whatsapp' => (string) config('services.whatsapp.number', '5492625514696'),
            'instagram' => '@laolla.vegana',
            'mensaje_bienvenida' => 'Comidas congeladas 100% veganas, caseras y listas para tu freezer. Armá tu pedido y envialo por WhatsApp.',
            'horarios' => "Lunes a Sábados de 9:00 a 20:00 hs.\nConsultanos disponibilidad para el día.",
            'texto_zona_envio' => "Realizamos envíos a domicilio a coordinar por WhatsApp.\nEl costo del envío no está incluido en el total del pedido y se acuerda según tu zona.",
            'texto_como_comprar' => "1. Elegí tus productos y presentaciones favoritas en el catálogo.\n2. Revisá tu carrito y completá tus datos de entrega o retiro.\n3. Al confirmar, se abre WhatsApp con tu pedido listo para enviarnos.\n4. Coordinamos el horario de entrega/retiro y el medio de pago directamente por chat.",
            'pedido_minimo' => null,
            'logo' => null,
        ];
    }
}
