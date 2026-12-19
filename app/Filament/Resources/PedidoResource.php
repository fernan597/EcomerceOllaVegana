<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PedidoResource\Pages;
use App\Models\Configuracion;
use App\Models\Pedido;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PedidoResource extends Resource
{
    protected static ?string $model = Pedido::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Ventas';

    protected static ?string $modelLabel = 'Pedido';

    protected static ?string $pluralModelLabel = 'Pedidos';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('estado')
                ->label('Estado')
                ->options(Pedido::ESTADOS)
                ->required(),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Resumen del pedido')
                ->columns(4)
                ->schema([
                    Infolists\Components\TextEntry::make('codigo')
                        ->label('Código')
                        ->badge()
                        ->color('primary')
                        ->copyable(),

                    Infolists\Components\TextEntry::make('estado')
                        ->label('Estado')
                        ->badge()
                        ->formatStateUsing(fn (string $state): string => Pedido::ESTADOS[$state] ?? $state)
                        ->color(fn (string $state): string => self::colorEstado($state)),

                    Infolists\Components\TextEntry::make('total')
                        ->label('Total productos')
                        ->formatStateUsing(fn ($state): string => formato_ars($state))
                        ->weight('bold')
                        ->size(Infolists\Components\TextEntry\TextEntrySize::Large),

                    Infolists\Components\TextEntry::make('created_at')
                        ->label('Fecha y hora')
                        ->dateTime('d/m/Y H:i'),
                ]),

            Infolists\Components\Section::make('Datos del cliente y entrega')
                ->columns(2)
                ->schema([
                    Infolists\Components\TextEntry::make('nombre_cliente')
                        ->label('Cliente')
                        ->weight('semibold'),

                    Infolists\Components\TextEntry::make('telefono')
                        ->label('Teléfono / WhatsApp')
                        ->copyable(),

                    Infolists\Components\TextEntry::make('tipo_entrega')
                        ->label('Modalidad de entrega')
                        ->badge()
                        ->formatStateUsing(fn (string $state): string => Pedido::TIPOS_ENTREGA[$state] ?? $state)
                        ->color(fn (string $state): string => $state === Pedido::ENTREGA_ENVIO ? 'warning' : 'success'),

                    Infolists\Components\TextEntry::make('direccion')
                        ->label('Dirección')
                        ->placeholder('Retiro sin envío'),

                    Infolists\Components\TextEntry::make('fecha_entrega_estimada')
                        ->label('Fecha estimada de entrega')
                        ->date('d/m/Y')
                        ->placeholder('A coordinar'),

                    Infolists\Components\TextEntry::make('notas')
                        ->label('Notas del cliente')
                        ->placeholder('Sin notas')
                        ->columnSpanFull(),
                ]),

            Infolists\Components\Section::make('Productos pedidos (precios guardados al momento de la compra)')
                ->schema([
                    Infolists\Components\RepeatableEntry::make('items')
                        ->label('')
                        ->columns(5)
                        ->schema([
                            Infolists\Components\TextEntry::make('cantidad')
                                ->label('Cant.')
                                ->formatStateUsing(fn ($state): string => $state . 'x')
                                ->weight('bold'),

                            Infolists\Components\TextEntry::make('nombre_producto_snapshot')
                                ->label('Producto')
                                ->columnSpan(2)
                                ->weight('semibold'),

                            Infolists\Components\TextEntry::make('nombre_presentacion_snapshot')
                                ->label('Presentación')
                                ->badge()
                                ->color('gray'),

                            Infolists\Components\TextEntry::make('subtotal')
                                ->label('Subtotal')
                                ->formatStateUsing(fn ($state, $record): string => formato_ars($state) . ' (' . formato_ars($record->precio_snapshot) . ' c/u)')
                                ->weight('bold'),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('items'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('codigo')
                    ->label('Código')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('nombre_cliente')
                    ->label('Cliente')
                    ->searchable()
                    ->description(fn (Pedido $record): string => $record->telefono),

                Tables\Columns\TextColumn::make('tipo_entrega')
                    ->label('Entrega')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Pedido::TIPOS_ENTREGA[$state] ?? $state)
                    ->color(fn (string $state): string => $state === Pedido::ENTREGA_ENVIO ? 'warning' : 'success'),

                Tables\Columns\TextColumn::make('fecha_entrega_estimada')
                    ->label('Fecha estimada')
                    ->date('d/m/Y')
                    ->placeholder('A coordinar')
                    ->sortable(),

                Tables\Columns\TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state): string => formato_ars($state))
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\SelectColumn::make('estado')
                    ->label('Estado')
                    ->options(Pedido::ESTADOS)
                    ->selectablePlaceholder(false)
                    ->afterStateUpdated(function (Pedido $record, string $state): void {
                        Notification::make()
                            ->title("Pedido #{$record->codigo} actualizado a " . (Pedido::ESTADOS[$state] ?? $state))
                            ->success()
                            ->send();
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(Pedido::ESTADOS),

                Tables\Filters\SelectFilter::make('tipo_entrega')
                    ->label('Tipo de entrega')
                    ->options(Pedido::TIPOS_ENTREGA),
            ])
            ->actions([
                Tables\Actions\Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('success')
                    ->visible(fn (Pedido $record): bool => self::urlWhatsappCliente($record) !== '')
                    ->url(fn (Pedido $record): string => self::urlWhatsappCliente($record), shouldOpenInNewTab: true),

                Tables\Actions\ViewAction::make()
                    ->label('Ver'),
            ]);
    }

    public static function urlWhatsappCliente(Pedido $pedido): string
    {
        $telefonoNormalizado = normalizar_telefono_argentina($pedido->telefono);

        if ($telefonoNormalizado === '') {
            return '';
        }

        $negocio = Configuracion::actual()->nombre_negocio;
        $mensaje = "Hola {$pedido->nombre_cliente}! Te escribimos desde {$negocio} por tu pedido #{$pedido->codigo}.";

        return whatsapp_url($telefonoNormalizado, $mensaje, usarFallbackNegocio: false);
    }

    public static function colorEstado(string $estado): string
    {
        return match ($estado) {
            Pedido::ESTADO_NUEVO => 'warning',
            Pedido::ESTADO_CONFIRMADO => 'info',
            Pedido::ESTADO_ENTREGADO => 'success',
            Pedido::ESTADO_CANCELADO => 'danger',
            default => 'gray',
        };
    }

    public static function getNavigationBadge(): ?string
    {
        $nuevos = Pedido::query()->where('estado', Pedido::ESTADO_NUEVO)->count();

        return $nuevos > 0 ? (string) $nuevos : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPedidos::route('/'),
            'view' => Pages\ViewPedido::route('/{record}'),
        ];
    }
}
