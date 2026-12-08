<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Models\Producto;
use App\Services\CatalogoCacheService;
use Illuminate\View\View;

class CatalogoController extends Controller
{
    public function __construct(
        protected CatalogoCacheService $catalogoCache,
    ) {}

    public function index(): View
    {
        $configuracion = Configuracion::actual();
        $categorias = $this->catalogoCache->obtenerCategoriasConProductos();

        $destacados = $categorias
            ->flatMap(fn ($categoria) => $categoria->productos)
            ->filter(fn (Producto $producto): bool => $producto->destacado && $producto->disponible)
            ->values();

        return view('catalogo.index', [
            'configuracion' => $configuracion,
            'categorias' => $categorias,
            'destacados' => $destacados,
        ]);
    }

    public function show(string $slug): View
    {
        $configuracion = Configuracion::actual();

        $producto = Producto::query()
            ->where('slug', $slug)
            ->whereHas('categoria', fn ($q) => $q->where('activa', true))
            ->with([
                'categoria',
                'presentaciones' => fn ($q) => $q->orderBy('orden')->orderBy('id'),
            ])
            ->firstOrFail();

        $relacionados = Producto::query()
            ->where('categoria_id', $producto->categoria_id)
            ->where('id', '!=', $producto->id)
            ->disponibles()
            ->ordenado()
            ->with([
                'categoria',
                'presentaciones' => fn ($q) => $q->orderBy('orden')->orderBy('id'),
            ])
            ->limit(4)
            ->get();

        return view('catalogo.show', [
            'configuracion' => $configuracion,
            'producto' => $producto,
            'relacionados' => $relacionados,
        ]);
    }
}
