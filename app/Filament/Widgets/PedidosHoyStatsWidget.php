<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\PedidoResource;
use App\Models\Pedido;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PedidosHoyStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $hoyInicio = now()->startOfDay();
        $hoyFin = now()->endOfDay();

        $pedidosHoy = Pedido::query()
            ->whereBetween('created_at', [$hoyInicio, $hoyFin])
            ->where('estado', '!=', Pedido::ESTADO_CANCELADO)
            ->get(['total']);

        $cantidadHoy = $pedidosHoy->count();
        $totalHoy = (int) $pedidosHoy->sum('total');

        $pendientes = Pedido::query()
            ->where('estado', Pedido::ESTADO_NUEVO)
            ->count();

        $totalMes = (int) Pedido::query()
            ->where('created_at', '>=', now()->startOfMonth())
            ->whereIn('estado', [Pedido::ESTADO_CONFIRMADO, Pedido::ESTADO_ENTREGADO])
            ->sum('total');

        return [
            Stat::make('Pedidos de hoy', (string) $cantidadHoy)
                ->description('Estimado hoy: ' . formato_ars($totalHoy))
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('primary')
                ->url(PedidoResource::getUrl('index')),

            Stat::make('Pendientes por confirmar', (string) $pendientes)
                ->description($pendientes > 0 ? 'Pedidos en estado Nuevo' : 'Todo al día')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendientes > 0 ? 'warning' : 'success')
                ->url(PedidoResource::getUrl('index', ['tableFilters' => ['estado' => ['value' => Pedido::ESTADO_NUEVO]]])),

            Stat::make('Confirmados / entregados del mes', formato_ars($totalMes))
                ->description('Acumulado de ' . now()->translatedFormat('F'))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
        ];
    }
}
