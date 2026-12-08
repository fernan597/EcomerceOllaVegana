<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PresentacionResource\Pages;
use App\Models\Presentacion;
use App\Services\ActualizacionMasivaPreciosService;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PresentacionResource extends Resource
{
    protected static ?string $model = Presentacion::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Catálogo';

    protected static ?string $modelLabel = 'Presentación';

    protected static ?string $pluralModelLabel = 'Presentaciones';

    protected static ?string $slug = 'presentaciones';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['producto.categoria']))
            ->defaultSort('producto_id')
            ->columns([
                Tables\Columns\TextColumn::make('producto.categoria.nombre')
                    ->label('Categoría')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                Tables\Columns\TextColumn::make('producto.nombre')
                    ->label('Producto')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),

                Tables\Columns\TextColumn::make('nombre')
                    ->label('Presentación')
                    ->searchable(),

                Tables\Columns\TextColumn::make('precio')
                    ->label('Precio actual')
                    ->formatStateUsing(fn ($state): string => formato_ars($state))
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\ToggleColumn::make('disponible')
                    ->label('Disponible'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('categoria')
                    ->label('Categoría')
                    ->relationship('producto.categoria', 'nombre')
                    ->preload(),

                Tables\Filters\TernaryFilter::make('disponible')
                    ->label('Disponible'),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('actualizar_precios_masivo')
                    ->label('Actualizar precios (%)')
                    ->icon('heroicon-o-currency-dollar')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Actualizar precios seleccionados')
                    ->modalDescription('Se aplicará el porcentaje con redondeo sobre las presentaciones tildadas y quedará registrado en el historial.')
                    ->form([
                        Forms\Components\TextInput::make('porcentaje')
                            ->label('Porcentaje (%)')
                            ->numeric()
                            ->required()
                            ->minValue(-90)
                            ->maxValue(500)
                            ->step(0.5)
                            ->default(10)
                            ->suffix('%'),

                        Forms\Components\Select::make('redondeo')
                            ->label('Redondeo')
                            ->options([
                                100 => 'Al múltiplo de $100 más cercano',
                                50 => 'Al múltiplo de $50 más cercano',
                            ])
                            ->default(100)
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        $porcentaje = (float) $data['porcentaje'];
                        if ($porcentaje == 0.0) {
                            Notification::make()
                                ->title('El porcentaje debe ser distinto de 0')
                                ->warning()
                                ->send();

                            return;
                        }

                        $cambio = app(ActualizacionMasivaPreciosService::class)->aplicar(
                            categoriaId: null,
                            presentacionIds: $records->pluck('id')->all(),
                            porcentaje: $porcentaje,
                            redondeo: (int) $data['redondeo'],
                            userId: auth()->id(),
                        );

                        Notification::make()
                            ->title("Se actualizaron {$cambio->presentaciones_afectadas} presentaciones")
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPresentaciones::route('/'),
        ];
    }
}
