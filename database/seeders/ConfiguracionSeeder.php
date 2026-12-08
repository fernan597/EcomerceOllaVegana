<?php

namespace Database\Seeders;

use App\Models\Configuracion;
use Illuminate\Database\Seeder;

class ConfiguracionSeeder extends Seeder
{
    public function run(): void
    {
        if (Configuracion::query()->exists()) {
            return;
        }

        Configuracion::query()->create([
            'nombre_negocio' => 'La Olla Vegana by Ceci',
            'whatsapp' => (string) config('services.whatsapp.number', ''),
            'instagram' => '@laolla.vegana',
            'mensaje_bienvenida' => 'Comidas congeladas 100% veganas, caseras y listas para tu freezer. Elegí tus productos y enviá tu pedido por WhatsApp en pocos toques.',
            'horarios' => "Lunes a Sábados de 9:00 a 20:00 hs.\nEntregas y retiros con coordinación previa por WhatsApp.",
            'texto_zona_envio' => "Realizamos envíos a domicilio a coordinar.\nEl costo del envío no está incluido en el total del pedido y se coordina por WhatsApp según tu dirección. También podés elegir retiro sin cargo.",
            'texto_como_comprar' => "1. Recorré el catálogo, elegí la presentación (Docena, 1/2 docena, Kg, etc.) y tocá \"Agregar\".\n2. Abrí tu carrito para revisar cantidades y el total de productos.\n3. Completá tus datos y elegí envío a coordinar o retiro.\n4. Al confirmar, se abre WhatsApp con tu pedido listo para enviarnos y coordinar horario y pago.",
            'pedido_minimo' => null,
            'logo' => null,
        ]);

        Configuracion::limpiarCache();
    }
}
