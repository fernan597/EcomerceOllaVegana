<?php

namespace Database\Factories;

use App\Models\Pedido;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pedido>
 */
class PedidoFactory extends Factory
{
    protected $model = Pedido::class;

    public function definition(): array
    {
        $tipoEntrega = $this->faker->randomElement([Pedido::ENTREGA_ENVIO, Pedido::ENTREGA_RETIRO]);

        return [
            'codigo' => Pedido::generarCodigoUnico(),
            'nombre_cliente' => $this->faker->name(),
            'telefono' => '5492625' . $this->faker->numerify('######'),
            'tipo_entrega' => $tipoEntrega,
            'direccion' => $tipoEntrega === Pedido::ENTREGA_ENVIO ? $this->faker->streetAddress() : null,
            'notas' => $this->faker->optional(0.4)->sentence(),
            'total' => $this->faker->numberBetween(60, 400) * 100,
            'estado' => Pedido::ESTADO_NUEVO,
        ];
    }
}
