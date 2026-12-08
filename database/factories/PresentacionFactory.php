<?php

namespace Database\Factories;

use App\Models\Presentacion;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Presentacion>
 */
class PresentacionFactory extends Factory
{
    protected $model = Presentacion::class;

    public function definition(): array
    {
        return [
            'producto_id' => Producto::factory(),
            'nombre' => $this->faker->randomElement(['Docena', '1/2 docena', 'Único', 'Kg', '1/2 kg', 'Unidad']),
            'precio' => $this->faker->numberBetween(50, 250) * 100,
            'disponible' => true,
            'orden' => 1,
        ];
    }

    public function agotada(): static
    {
        return $this->state(fn (): array => ['disponible' => false]);
    }
}
