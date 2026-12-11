<?php

namespace App\Filament\Pages;

use App\Models\CambioPrecio;
use App\Models\Categoria;
use App\Models\Presentacion;
use App\Services\ActualizacionMasivaPreciosService;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class ActualizarPreciosPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationGroup = 'Catálogo';

    protected static ?string $navigationLabel = 'Actualizar precios';

    protected static ?string $title = 'Actualización masiva de precios';

    protected static ?string $slug = 'actualizar-precios';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.actualizar-precios';

    public ?array $data = [];

    /** @var array<int, array<string, mixed>> */
    public array $vistaPrevia = [];

    public bool $tieneVistaPrevia = false;

    public function mount(): void
    {
        $this->form->fill([
            'alcance' => 'categoria',
            'categoria_id' => null,
            'presentacion_ids' => [],
            'porcentaje' => 10,
            'redondeo' => 100,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Configurar ajuste de precios')
                    ->description('Elegí qué precios querés ajustar, el porcentaje (+ para aumentar, - para bajar) y el redondeo. Primero verás una vista previa antes de confirmar.')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('alcance')
                            ->label('¿Qué precios querés actualizar?')
                            ->options([
                                'categoria' => 'Una categoría completa',
                                'todas' => 'Todo el catálogo',
                                'seleccion' => 'Presentaciones puntuales',
                            ])
                            ->default('categoria')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn () => $this->limpiarVistaPrevia()),

                        Forms\Components\Select::make('categoria_id')
                            ->label('Categoría')
                            ->options(fn (): array => Categoria::query()->ordenado()->pluck('nombre', 'id')->all())
                            ->searchable()
                            ->visible(fn (Get $get): bool => $get('alcance') === 'categoria')
                            ->required(fn (Get $get): bool => $get('alcance') === 'categoria')
                            ->live()
                            ->afterStateUpdated(fn () => $this->limpiarVistaPrevia()),

                        Forms\Components\Select::make('presentacion_ids')
                            ->label('Presentaciones')
                            ->multiple()
                            ->searchable()
                            ->options(function (): array {
                                return Presentacion::query()
                                    ->with('producto')
                                    ->get()
                                    ->mapWithKeys(fn (Presentacion $p): array => [
                                        $p->id => ($p->producto?->nombre ?? 'Producto') . " — {$p->nombre} (" . formato_ars($p->precio) . ')',
                                    ])
                                    ->all();
                            })
                            ->visible(fn (Get $get): bool => $get('alcance') === 'seleccion')
                            ->required(fn (Get $get): bool => $get('alcance') === 'seleccion')
                            ->columnSpanFull()
                            ->live()
                            ->afterStateUpdated(fn () => $this->limpiarVistaPrevia()),

                        Forms\Components\TextInput::make('porcentaje')
                            ->label('Porcentaje (%)')
                            ->numeric()
                            ->required()
                            ->minValue(-90)
                            ->maxValue(500)
                            ->step(0.5)
                            ->suffix('%')
                            ->helperText('Ej: 10 para aumentar un 10%, o -5 para bajar un 5%.')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn () => $this->limpiarVistaPrevia()),

                        Forms\Components\Select::make('redondeo')
                            ->label('Redondeo')
                            ->options([
                                100 => 'Al múltiplo de $100 más cercano',
                                50 => 'Al múltiplo de $50 más cercano',
                            ])
                            ->default(100)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn () => $this->limpiarVistaPrevia()),
                    ]),
            ])
            ->statePath('data');
    }

    public function generarVistaPrevia(): void
    {
        $estado = $this->form->getState();
        $porcentaje = (float) ($estado['porcentaje'] ?? 0);

        if ($porcentaje == 0.0) {
            Notification::make()
                ->title('Ingresá un porcentaje distinto de 0')
                ->warning()
                ->send();

            return;
        }

        [$categoriaId, $presentacionIds, $aplicarATodas] = $this->resolverAlcance($estado);

        $preview = app(ActualizacionMasivaPreciosService::class)->previsualizar(
            categoriaId: $categoriaId,
            presentacionIds: $presentacionIds,
            porcentaje: $porcentaje,
            redondeo: (int) ($estado['redondeo'] ?? 100),
            aplicarATodas: $aplicarATodas,
        );

        $this->vistaPrevia = $preview->all();
        $this->tieneVistaPrevia = true;
    }

    public function aplicarCambiosAction(): Action
    {
        return Action::make('aplicarCambios')
            ->label('Aplicar nuevos precios')
            ->color('primary')
            ->icon('heroicon-o-check-circle')
            ->requiresConfirmation()
            ->modalHeading('Confirmar actualización de precios')
            ->modalDescription(function (): string {
                $cantidad = count($this->vistaPrevia);
                $porcentaje = (float) ($this->data['porcentaje'] ?? 0);
                $redondeo = (int) ($this->data['redondeo'] ?? 100);
                $signo = $porcentaje > 0 ? '+' : '';

                return "Se actualizarán {$cantidad} presentaciones aplicando {$signo}{$porcentaje}% con redondeo a \${$redondeo}. El cambio se aplicará en la tienda inmediatamente y quedará registrado en el historial.";
            })
            ->modalSubmitActionLabel('Sí, actualizar precios')
            ->action(function (): void {
                $estado = $this->form->getState();
                [$categoriaId, $presentacionIds, $aplicarATodas] = $this->resolverAlcance($estado);

                $cambio = app(ActualizacionMasivaPreciosService::class)->aplicar(
                    categoriaId: $categoriaId,
                    presentacionIds: $presentacionIds,
                    porcentaje: (float) $estado['porcentaje'],
                    redondeo: (int) $estado['redondeo'],
                    userId: auth()->id(),
                    aplicarATodas: $aplicarATodas,
                );

                $this->limpiarVistaPrevia();

                Notification::make()
                    ->title("Se actualizaron {$cambio->presentaciones_afectadas} presentaciones")
                    ->success()
                    ->send();
            });
    }

    /**
     * @return Collection<int, CambioPrecio>
     */
    public function getHistorialProperty(): Collection
    {
        return CambioPrecio::query()
            ->with(['categoria', 'user'])
            ->latest('created_at')
            ->limit(15)
            ->get();
    }

    protected function limpiarVistaPrevia(): void
    {
        $this->vistaPrevia = [];
        $this->tieneVistaPrevia = false;
    }

    /**
     * @return array{0: ?int, 1: ?array<int, int>, 2: bool}
     */
    protected function resolverAlcance(array $estado): array
    {
        $alcance = $estado['alcance'] ?? 'todas';

        if ($alcance === 'categoria') {
            return [(int) $estado['categoria_id'], null, false];
        }

        if ($alcance === 'seleccion') {
            return [null, array_map('intval', $estado['presentacion_ids'] ?? []), false];
        }

        return [null, null, true];
    }
}
