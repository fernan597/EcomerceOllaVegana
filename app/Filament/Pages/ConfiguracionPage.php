<?php

namespace App\Filament\Pages;

use App\Models\Configuracion;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ConfiguracionPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Ajustes';

    protected static ?string $navigationLabel = 'Configuración';

    protected static ?string $title = 'Configuración del negocio';

    protected static ?string $slug = 'configuracion';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.configuracion';

    public ?array $data = [];

    public function mount(): void
    {
        $config = $this->obtenerRegistro();

        $this->form->fill($config->only([
            'nombre_negocio',
            'whatsapp',
            'instagram',
            'mensaje_bienvenida',
            'horarios',
            'texto_zona_envio',
            'texto_como_comprar',
            'pedido_minimo',
            'logo',
        ]));
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identidad y contacto')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('nombre_negocio')
                            ->label('Nombre del negocio')
                            ->required()
                            ->maxLength(150),

                        Forms\Components\TextInput::make('instagram')
                            ->label('Instagram')
                            ->maxLength(100)
                            ->placeholder('@laolla.vegana'),

                        Forms\Components\TextInput::make('whatsapp')
                            ->label('WhatsApp de pedidos')
                            ->maxLength(40)
                            ->placeholder('5492625514696')
                            ->helperText('Formato internacional solo números (ej: 5492625514696). Si lo dejás vacío se usa WHATSAPP_NUMBER del archivo .env.'),

                        Forms\Components\TextInput::make('pedido_minimo')
                            ->label('Pedido mínimo (opcional, en ARS)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->prefix('$')
                            ->placeholder('Sin mínimo')
                            ->helperText('Dejalo vacío si no querés exigir un monto mínimo.'),

                        Forms\Components\FileUpload::make('logo')
                            ->label('Logo (opcional)')
                            ->disk('public')
                            ->directory('marca')
                            ->image()
                            ->maxSize(2048)
                            ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg', 'image/svg+xml'])
                            ->helperText('Si colocás manualmente storage/app/public/logo.png y dejás este campo vacío, la web lo toma automáticamente.')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Textos de la tienda y "Cómo comprar"')
                    ->schema([
                        Forms\Components\Textarea::make('mensaje_bienvenida')
                            ->label('Mensaje de bienvenida (Home)')
                            ->rows(3)
                            ->maxLength(500),

                        Forms\Components\Textarea::make('horarios')
                            ->label('Horarios de atención y entrega')
                            ->rows(3)
                            ->maxLength(1000),

                        Forms\Components\Textarea::make('texto_zona_envio')
                            ->label('Zonas y modalidad de envío')
                            ->rows(3)
                            ->maxLength(1000),

                        Forms\Components\Textarea::make('texto_como_comprar')
                            ->label('Cómo comprar (paso a paso)')
                            ->rows(5)
                            ->maxLength(2000),
                    ]),
            ])
            ->statePath('data');
    }

    public function guardar(): void
    {
        $estado = $this->form->getState();

        if (isset($estado['pedido_minimo']) && ($estado['pedido_minimo'] === '' || (int) $estado['pedido_minimo'] <= 0)) {
            $estado['pedido_minimo'] = null;
        }

        $estado['whatsapp'] = limpiar_telefono_whatsapp($estado['whatsapp'] ?? '');

        $config = $this->obtenerRegistro();
        $config->update($estado);

        Notification::make()
            ->title('Configuración guardada')
            ->success()
            ->send();
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('guardar')
                ->label('Guardar cambios')
                ->submit('guardar'),
        ];
    }

    protected function obtenerRegistro(): Configuracion
    {
        return Configuracion::query()->firstOrCreate(
            [],
            [
                'nombre_negocio' => 'La Olla Vegana by Ceci',
                'whatsapp' => (string) config('services.whatsapp.number', ''),
                'instagram' => '@laolla.vegana',
            ]
        );
    }
}
