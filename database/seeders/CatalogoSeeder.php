<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Presentacion;
use App\Models\Producto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $catalogo = [
            [
                'nombre' => 'Empanadas',
                'nota' => null,
                'productos' => [
                    ['nombre' => 'Empanadas de verduras', 'presentaciones' => [['Docena', 10000]]],
                    ['nombre' => 'Empanadas de pollo vegetal', 'presentaciones' => [['Docena', 11000]]],
                    ['nombre' => 'Empanadas de carne vegetal', 'presentaciones' => [['Docena', 11000]]],
                    ['nombre' => 'Empanadas capresse', 'presentaciones' => [['Docena', 13000]]],
                    ['nombre' => 'Empanadas árabes', 'presentaciones' => [['Docena', 12000]]],
                    ['nombre' => 'Empanadas de jamón y queso', 'presentaciones' => [['Docena', 13000]]],
                ],
            ],
            [
                'nombre' => 'Pizzas',
                'nota' => null,
                'productos' => [
                    ['nombre' => 'Pizza común', 'presentaciones' => [['Único', 10500]]],
                    ['nombre' => 'Pizza caramelizada', 'presentaciones' => [['Único', 11500]]],
                    ['nombre' => 'Pizza de verduras', 'presentaciones' => [['Único', 11500]]],
                    ['nombre' => 'Pizza de chorizos', 'presentaciones' => [['Único', 12000]]],
                    ['nombre' => 'Pizza especial', 'presentaciones' => [['Único', 13000]]],
                ],
            ],
            [
                'nombre' => 'Hamburguesas',
                'nota' => null,
                'productos' => [
                    ['nombre' => 'Hamburguesas base de lentejas', 'presentaciones' => [['Docena', 12000], ['1/2 docena', 6500]]],
                    ['nombre' => 'Hamburguesas base de garbanzos', 'presentaciones' => [['Docena', 12000], ['1/2 docena', 6500]]],
                    ['nombre' => 'Hamburguesas base porotos rojos', 'presentaciones' => [['Docena', 12000], ['1/2 docena', 6500]]],
                    ['nombre' => 'Hamburguesas base zapallo', 'presentaciones' => [['Docena', 11000], ['1/2 docena', 6000]]],
                    ['nombre' => 'Hamburguesas base arvejas y acelga', 'presentaciones' => [['Docena', 11000], ['1/2 docena', 6000]]],
                    ['nombre' => 'Hamburguesas base soja', 'presentaciones' => [['Docena', 11000], ['1/2 docena', 6000]]],
                ],
            ],
            [
                'nombre' => 'Milanesas',
                'nota' => null,
                'productos' => [
                    ['nombre' => 'Milanesas de garbanzos', 'presentaciones' => [['Docena', 12000], ['1/2 docena', 6500]]],
                    ['nombre' => 'Milanesas de lentejas', 'presentaciones' => [['Docena', 12000], ['1/2 docena', 6500]]],
                    ['nombre' => 'Milanesas de soja', 'presentaciones' => [['Docena', 10000], ['1/2 docena', 5500]]],
                    ['nombre' => 'Milanesas de pollo vegetal', 'presentaciones' => [['Docena', 12000], ['1/2 docena', 6500]]],
                    ['nombre' => 'Milanesas de seitán', 'presentaciones' => [['Docena', 11000], ['1/2 docena', 6000]]],
                    ['nombre' => 'Milanesas de berenjenas', 'presentaciones' => [['Docena', 10500], ['1/2 docena', 5500]]],
                ],
            ],
            [
                'nombre' => 'Bifes',
                'nota' => null,
                'productos' => [
                    ['nombre' => 'Bifes de garbanzos', 'presentaciones' => [['Docena', 11000], ['1/2 docena', 6000]]],
                    ['nombre' => 'Bifes de seitán', 'presentaciones' => [['Docena', 10000], ['1/2 docena', 5500]]],
                    ['nombre' => 'Bifes de matambre', 'presentaciones' => [['Docena', 12000], ['1/2 docena', 6500]]],
                ],
            ],
            [
                'nombre' => 'Nuggets',
                'nota' => null,
                'productos' => [
                    ['nombre' => 'Nuggets de porotos blancos', 'presentaciones' => [['Único', 6500]]],
                    ['nombre' => 'Nuggets de soja', 'presentaciones' => [['Único', 6000]]],
                    ['nombre' => 'Nuggets de tofu', 'presentaciones' => [['Único', 7500]]],
                ],
            ],
            [
                'nombre' => 'Salchichas y chorizos',
                'nota' => null,
                'productos' => [
                    ['nombre' => 'Salchichas base de verduras y condimentos', 'presentaciones' => [['Docena', 10000], ['1/2 docena', 5500]]],
                    ['nombre' => 'Chorizos base de soja', 'presentaciones' => [['Docena', 11000], ['1/2 docena', 6000]]],
                    ['nombre' => 'Chorizos base de lentejas', 'presentaciones' => [['Docena', 12000], ['1/2 docena', 6500]]],
                    ['nombre' => 'Chorizos base de porotos blancos', 'presentaciones' => [['Docena', 12000], ['1/2 docena', 6500]]],
                ],
            ],
            [
                'nombre' => 'Parrillada',
                'nota' => null,
                'productos' => [
                    [
                        'nombre' => 'Parrillada',
                        'descripcion' => 'Incluye morcilla, matambre, chorizo, salchicha y vacío (una unidad de cada producto) + salsa',
                        'destacado' => true,
                        'presentaciones' => [['Único', 15000]],
                    ],
                ],
            ],
            [
                'nombre' => 'Sándwiches de miga',
                'nota' => null,
                'productos' => [
                    ['nombre' => 'Sándwiches de miga jamón y queso veg', 'presentaciones' => [['Docena', 22000], ['Unidad', 2100]]],
                    ['nombre' => 'Sándwiches de miga primavera', 'presentaciones' => [['Docena', 25000], ['Unidad', 2400]]],
                ],
            ],
            [
                'nombre' => 'Tofu',
                'nota' => null,
                'productos' => [
                    ['nombre' => 'Tofu', 'presentaciones' => [['Kg', 14000], ['1/2 kg', 7500]]],
                ],
            ],
            [
                'nombre' => 'Escabeches',
                'nota' => '350cc',
                'productos' => [
                    ['nombre' => 'Escabeche de legumbres', 'presentaciones' => [['Único', 7000]]],
                    ['nombre' => 'Escabeche de pimiento', 'presentaciones' => [['Único', 7000]]],
                    ['nombre' => 'Escabeche de berenjena', 'presentaciones' => [['Único', 6500]]],
                    ['nombre' => 'Escabeche mix verduras', 'presentaciones' => [['Único', 6500]]],
                ],
            ],
            [
                'nombre' => 'Humus',
                'nota' => '250cc',
                'productos' => [
                    ['nombre' => 'Humus de lentejas', 'presentaciones' => [['Único', 6000]]],
                    ['nombre' => 'Humus de garbanzos', 'presentaciones' => [['Único', 6000]]],
                    ['nombre' => 'Humus de arvejas', 'presentaciones' => [['Único', 5500]]],
                ],
            ],
            [
                'nombre' => 'Otros',
                'nota' => null,
                'productos' => [
                    ['nombre' => 'Bocha de jamón o queso', 'presentaciones' => [['Kg', 12000], ['1/2 kg', 6500]]],
                    ['nombre' => 'Cebolla caramelizada', 'presentaciones' => [['Único', 5000]]],
                    ['nombre' => 'Tarta de verduras', 'presentaciones' => [['Único', 9000]]],
                    ['nombre' => 'Pastel en fuente', 'presentaciones' => [['Único', 10000]]],
                ],
            ],
        ];

        foreach ($catalogo as $catIndex => $catData) {
            $categoria = Categoria::query()->updateOrCreate(
                ['slug' => Str::slug($catData['nombre'])],
                [
                    'nombre' => $catData['nombre'],
                    'orden' => $catIndex + 1,
                    'activa' => true,
                    'nota' => $catData['nota'],
                ]
            );

            foreach ($catData['productos'] as $prodIndex => $prodData) {
                $producto = Producto::query()->updateOrCreate(
                    ['slug' => Str::slug($prodData['nombre'])],
                    [
                        'categoria_id' => $categoria->id,
                        'nombre' => $prodData['nombre'],
                        'descripcion' => $prodData['descripcion'] ?? null,
                        'disponible' => true,
                        'destacado' => (bool) ($prodData['destacado'] ?? false),
                        'orden' => $prodIndex + 1,
                    ]
                );

                foreach ($prodData['presentaciones'] as $presIndex => [$presNombre, $presPrecio]) {
                    Presentacion::query()->updateOrCreate(
                        [
                            'producto_id' => $producto->id,
                            'nombre' => $presNombre,
                        ],
                        [
                            'precio' => $presPrecio,
                            'disponible' => true,
                            'orden' => $presIndex + 1,
                        ]
                    );
                }
            }
        }
    }
}
