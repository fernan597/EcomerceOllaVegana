<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    protected $model = Producto::class;

    public function definition(): array
    {
        $nombre = ucfirst($this->faker->unique()->words(3, true));

        return [
            'categoria_id' => Categoria::factory(),
            'nombre' => $nombre,
            'slug' => Str::slug($nombre) . '-' . $this->faker->unique()->numberBetween(100, 9999),
            'descripcion' => $this->faker->optional(0.5)->sentence(),
            'imagen' => null,
            'disponible' => true,
            'destacado' => false,
            'orden' => $this->faker->numberBetween(1, 50),
        ];
    }

    public function agotado(): static
    {
        return $this->state(fn (): array => ['disponible' => false]);
    }

    public function destacado(): static
    {
        return $this->state(fn (): array => ['destacado' => true]);
    }
}
