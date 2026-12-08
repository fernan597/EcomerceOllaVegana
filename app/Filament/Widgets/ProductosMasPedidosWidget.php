<?php

namespace App\Filament\Widgets;

use App\Models\Pedido;
use App\Models\PedidoItem;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ProductosMasPedidosWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Productos más pedidos';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                PedidoItem::query()
                    ->join('pedidos', 'pedidos.id', '=', 'pedido_items.pedido_id')
                    ->where('pedidos.estado', '!=', Pedido::ESTADO_CANCELADO)
                    ->select([
                        DB::raw('MIN(pedido_items.id) as id'),
                        'pedido_items.nombre_producto_snapshot',
                        'pedido_items.nombre_presentacion_snapshot',
                        DB::raw('SUM(pedido_items.cantidad) as total_unidades'),
                        DB::raw('SUM(pedido_items.subtotal) as total_facturado'),
                    ])
                    ->groupBy(
                        'pedido_items.nombre_producto_snapshot',
                        'pedido_items.nombre_presentacion_snapshot'
                    )
                    ->orderByDesc('total_unidades')
            )
            ->defaultPaginationPageOption(5)
            ->columns([
                Tables\Columns\TextColumn::make('nombre_producto_snapshot')
                    ->label('Producto')
                    ->weight('semibold'),

                Tables\Columns\TextColumn::make('nombre_presentacion_snapshot')
                    ->label('Presentación')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('total_unidades')
                    ->label('Unidades pedidas')
                    ->numeric()
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('total_facturado')
                    ->label('Total acumulado')
                    ->formatStateUsing(fn ($state): string => formato_ars($state))
                    ->weight('bold'),
            ])
            ->emptyStateHeading('Todavía no hay pedidos registrados')
            ->emptyStateDescription('Cuando los clientes envíen pedidos desde la web, acá verás los productos más elegidos.');
    }
}
