<?php

namespace App\Services;

use App\Models\CambioPrecio;
use App\Models\Presentacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ActualizacionMasivaPreciosService
{
    public function __construct(
        protected CatalogoCacheService $catalogoCache,
    ) {}

    /**
     * Calcula el nuevo precio entero aplicando porcentaje y redondeo al múltiplo de $50 o $100.
     */
    public function calcularNuevoPrecio(int $precioActual, float $porcentaje, int $redondeo = 100): int
    {
        if (! in_array($redondeo, [50, 100], true)) {
            throw new InvalidArgumentException('El redondeo debe ser 50 o 100.');
        }

        if ($porcentaje == 0.0 || $porcentaje < -99 || $porcentaje > 500) {
            throw new InvalidArgumentException('El porcentaje debe ser distinto de 0 y estar entre -99% y 500%.');
        }

        $bruto = $precioActual * (1 + ($porcentaje / 100));
        $redondeado = (int) (round($bruto / $redondeo) * $redondeo);

        return max($redondeo, $redondeado);
    }

    /**
     * Genera la vista previa antes de aplicar sin modificar la base de datos.
     *
     * @param  array<int, int>|null  $presentacionIds
     * @return Collection<int, array{
     *     presentacion_id: int,
     *     categoria: string,
     *     producto: string,
     *     presentacion: string,
     *     precio_actual: int,
     *     precio_nuevo: int,
     *     diferencia: int
     * }>
     */
    public function previsualizar(
        ?int $categoriaId,
        ?array $presentacionIds,
        float $porcentaje,
        int $redondeo = 100,
        bool $aplicarATodas = false,
    ): Collection {
        return $this->construirConsulta($categoriaId, $presentacionIds, $aplicarATodas)
            ->with(['producto.categoria'])
            ->get()
            ->map(function (Presentacion $pres) use ($porcentaje, $redondeo): array {
                $actual = (int) $pres->precio;
                $nuevo = $this->calcularNuevoPrecio($actual, $porcentaje, $redondeo);

                return [
                    'presentacion_id' => $pres->id,
                    'categoria' => $pres->producto?->categoria?->nombre ?? '—',
                    'producto' => $pres->producto?->nombre ?? '—',
                    'presentacion' => $pres->nombre,
                    'precio_actual' => $actual,
                    'precio_nuevo' => $nuevo,
                    'diferencia' => $nuevo - $actual,
                ];
            })
            ->values();
    }

    /**
     * Aplica los nuevos precios en transacción, registra en cambios_precio e invalida caché.
     *
     * @param  array<int, int>|null  $presentacionIds
     */
    public function aplicar(
        ?int $categoriaId,
        ?array $presentacionIds,
        float $porcentaje,
        int $redondeo = 100,
        ?int $userId = null,
        bool $aplicarATodas = false,
    ): CambioPrecio {
        $cambio = DB::transaction(function () use ($categoriaId, $presentacionIds, $porcentaje, $redondeo, $userId, $aplicarATodas): CambioPrecio {
            $presentaciones = $this->construirConsulta($categoriaId, $presentacionIds, $aplicarATodas)->get();

            foreach ($presentaciones as $pres) {
                $nuevoPrecio = $this->calcularNuevoPrecio((int) $pres->precio, $porcentaje, $redondeo);
                if ($nuevoPrecio !== (int) $pres->precio) {
                    $pres->updateQuietly(['precio' => $nuevoPrecio]);
                }
            }

            return CambioPrecio::query()->create([
                'categoria_id' => $presentacionIds ? null : $categoriaId,
                'porcentaje' => $porcentaje,
                'redondeo' => $redondeo,
                'presentaciones_afectadas' => $presentaciones->count(),
                'user_id' => $userId,
                'created_at' => now(),
            ]);
        });

        $this->catalogoCache->limpiar();

        return $cambio;
    }

    /**
     * @param  array<int, int>|null  $presentacionIds
     */
    protected function construirConsulta(?int $categoriaId, ?array $presentacionIds, bool $aplicarATodas = false): Builder
    {
        $tieneSeleccion = $presentacionIds !== null && count($presentacionIds) > 0;

        if (! $tieneSeleccion && $categoriaId === null && ! $aplicarATodas) {
            throw new InvalidArgumentException('Indicá una categoría, una selección de presentaciones o habilitar aplicarATodas.');
        }

        $query = Presentacion::query()
            ->join('productos', 'productos.id', '=', 'presentaciones.producto_id')
            ->join('categorias', 'categorias.id', '=', 'productos.categoria_id')
            ->select('presentaciones.*')
            ->orderBy('categorias.orden')
            ->orderBy('productos.orden')
            ->orderBy('presentaciones.orden');

        if ($tieneSeleccion) {
            $query->whereIn('presentaciones.id', array_map('intval', $presentacionIds));
        } elseif ($categoriaId !== null) {
            $query->where('productos.categoria_id', $categoriaId);
        }

        return $query;
    }
}
