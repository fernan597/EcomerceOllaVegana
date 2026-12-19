<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Presentacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CrearPedidoService
{
    /**
     * Valida disponibilidad real en BD, recalcula todos los precios desde servidor
     * (nunca confía en precios del navegador) y guarda Pedido + PedidoItems con snapshots.
     *
     * @param  array{
     *     nombre_cliente: string,
     *     telefono: string,
     *     tipo_entrega: string,
     *     direccion?: ?string,
     *     fecha_entrega_estimada?: ?string,
     *     notas?: ?string,
     *     items: array<int, array{producto_id: int, presentacion_id: int, cantidad: int}>
     * }  $datos
     */
    public function ejecutar(array $datos): Pedido
    {
        $itemsConsolidados = $this->consolidarItems($datos['items'] ?? []);

        if ($itemsConsolidados === []) {
            throw ValidationException::withMessages([
                'items' => 'Tu carrito está vacío. Agregá al menos un producto.',
            ]);
        }

        return DB::transaction(function () use ($datos, $itemsConsolidados): Pedido {
            $presentacionIds = array_column($itemsConsolidados, 'presentacion_id');

            $presentaciones = Presentacion::query()
                ->with(['producto.categoria'])
                ->whereIn('id', $presentacionIds)
                ->get()
                ->keyBy('id');

            $lineas = [];
            $total = 0;

            foreach ($itemsConsolidados as $item) {
                /** @var ?Presentacion $presentacion */
                $presentacion = $presentaciones->get($item['presentacion_id']);

                if (! $presentacion || (int) $presentacion->producto_id !== (int) $item['producto_id']) {
                    throw ValidationException::withMessages([
                        'items' => 'Una de las presentaciones elegidas no corresponde al producto indicado.',
                    ]);
                }

                $producto = $presentacion->producto;
                $categoria = $producto?->categoria;

                if (! $producto || ! $categoria || ! $categoria->activa || ! $producto->disponible || ! $presentacion->disponible) {
                    $nombreProducto = $producto?->nombre ?? 'Un producto';
                    throw ValidationException::withMessages([
                        'items' => "{$nombreProducto} ({$presentacion->nombre}) ya no está disponible. Quitalo del carrito para continuar.",
                    ]);
                }

                $precioReal = (int) $presentacion->precio;
                $cantidad = (int) $item['cantidad'];
                $subtotal = $precioReal * $cantidad;
                $total += $subtotal;

                $lineas[] = [
                    'producto_id' => $producto->id,
                    'presentacion_id' => $presentacion->id,
                    'nombre_producto_snapshot' => $producto->nombre,
                    'nombre_presentacion_snapshot' => $presentacion->nombre,
                    'precio_snapshot' => $precioReal,
                    'cantidad' => $cantidad,
                    'subtotal' => $subtotal,
                ];
            }

            $configuracion = Configuracion::actual();
            if ($configuracion->pedido_minimo && $total < (int) $configuracion->pedido_minimo) {
                $minimo = formato_ars($configuracion->pedido_minimo);
                throw ValidationException::withMessages([
                    'items' => "El pedido mínimo es de {$minimo} (sin incluir el envío).",
                ]);
            }

            $tipoEntrega = $datos['tipo_entrega'];

            $pedido = Pedido::query()->create([
                'codigo' => Pedido::generarCodigoUnico(),
                'nombre_cliente' => trim((string) $datos['nombre_cliente']),
                'telefono' => trim((string) $datos['telefono']),
                'tipo_entrega' => $tipoEntrega,
                'direccion' => $tipoEntrega === Pedido::ENTREGA_ENVIO
                    ? (filled($datos['direccion'] ?? null) ? trim((string) $datos['direccion']) : null)
                    : null,
                'fecha_entrega_estimada' => filled($datos['fecha_entrega_estimada'] ?? null)
                    ? trim((string) $datos['fecha_entrega_estimada'])
                    : null,
                'notas' => filled($datos['notas'] ?? null) ? trim((string) $datos['notas']) : null,
                'total' => $total,
                'estado' => Pedido::ESTADO_NUEVO,
            ]);

            foreach ($lineas as $linea) {
                PedidoItem::query()->create([
                    'pedido_id' => $pedido->id,
                    ...$linea,
                ]);
            }

            return $pedido->load('items');
        });
    }

    /**
     * Agrupa posibles líneas duplicadas con mismo producto_id + presentacion_id.
     *
     * @param  array<int, array{producto_id: int|string, presentacion_id: int|string, cantidad: int|string}>  $items
     * @return array<int, array{producto_id: int, presentacion_id: int, cantidad: int}>
     */
    protected function consolidarItems(array $items): array
    {
        $agrupados = [];

        foreach ($items as $item) {
            $productoId = (int) ($item['producto_id'] ?? 0);
            $presentacionId = (int) ($item['presentacion_id'] ?? 0);
            $cantidad = (int) ($item['cantidad'] ?? 0);

            if ($productoId <= 0 || $presentacionId <= 0 || $cantidad <= 0) {
                continue;
            }

            $clave = $productoId . '-' . $presentacionId;
            if (! isset($agrupados[$clave])) {
                $agrupados[$clave] = [
                    'producto_id' => $productoId,
                    'presentacion_id' => $presentacionId,
                    'cantidad' => $cantidad,
                ];
            } else {
                $nuevaCantidad = $agrupados[$clave]['cantidad'] + $cantidad;

                if ($nuevaCantidad > 15) {
                    throw ValidationException::withMessages([
                        'items' => 'La cantidad máxima por producto y presentación es 15 unidades.',
                    ]);
                }

                $agrupados[$clave]['cantidad'] = $nuevaCantidad;
            }
        }

        return array_values($agrupados);
    }
}
