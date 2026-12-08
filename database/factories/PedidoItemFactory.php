<?php

namespace Database\Factories;

use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Presentacion;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PedidoItem>
 */
class PedidoItemFactory extends Factory
{
    protected $model = PedidoItem::class;

    public function definition(): array
    {
        $precio = $this->faker->numberBetween(50, 200) * 100;
        $cantidad = $this->faker->numberBetween(1, 3);

        return [
            'pedido_id' => Pedido::factory(),
            'producto_id' => Producto::factory(),
            'presentacion_id' => Presentacion::factory(),
            'nombre_producto_snapshot' => ucfirst($this->faker->words(2, true)),
            'nombre_presentacion_snapshot' => $this->faker->randomElement(['Docena', '1/2 docena', 'Único']),
            'precio_snapshot' => $precio,
            'cantidad' => $cantidad,
            'subtotal' => $precio * $cantidad,
        ];
    }
}
