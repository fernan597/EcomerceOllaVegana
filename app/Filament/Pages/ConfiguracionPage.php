<?php

namespace App\Filament\Pages;

use App\Models\Configuracion;
use App\Services\ImageService;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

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
            'carousel_imagen_1',
            'carousel_imagen_2',
            'carousel_imagen_3',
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

                Forms\Components\Section::make('Fotos del carrusel principal (Home)')
                    ->description('Subí hasta 3 fotos propias (se recortan en 4:3 y se optimizan a WebP automáticamente). También podés copiarlas manualmente en storage/app/public/carousel/ como slide-1.jpg, slide-2.jpg y slide-3.jpg.')
                    ->columns(3)
                    ->schema([
                        Forms\Components\FileUpload::make('carousel_imagen_1')
                            ->label('Foto 1 (Clásicos)')
                            ->disk('public')
                            ->directory('carousel')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios(['4:3'])
                            ->imageCropAspectRatio('4:3')
                            ->maxSize(5120)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->saveUploadedFileUsing(
                                fn (TemporaryUploadedFile $file): string => app(ImageService::class)
                                    ->guardarDesdeUploadedFile($file, 'carousel')
                            ),

                        Forms\Components\FileUpload::make('carousel_imagen_2')
                            ->label('Foto 2 (Presentaciones)')
                            ->disk('public')
                            ->directory('carousel')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios(['4:3'])
                            ->imageCropAspectRatio('4:3')
                            ->maxSize(5120)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->saveUploadedFileUsing(
                                fn (TemporaryUploadedFile $file): string => app(ImageService::class)
                                    ->guardarDesdeUploadedFile($file, 'carousel')
                            ),

                        Forms\Components\FileUpload::make('carousel_imagen_3')
                            ->label('Foto 3 (Parrillada y más)')
                            ->disk('public')
                            ->directory('carousel')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios(['4:3'])
                            ->imageCropAspectRatio('4:3')
                            ->maxSize(5120)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->saveUploadedFileUsing(
                                fn (TemporaryUploadedFile $file): string => app(ImageService::class)
                                    ->guardarDesdeUploadedFile($file, 'carousel')
                            ),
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

        $estado['whatsapp'] = normalizar_telefono_argentina($estado['whatsapp'] ?? '');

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
