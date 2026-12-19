<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductoResource\Pages;
use App\Models\Producto;
use App\Services\ImageService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ProductoResource extends Resource
{
    protected static ?string $model = Producto::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'Catálogo';

    protected static ?string $modelLabel = 'Producto';

    protected static ?string $pluralModelLabel = 'Productos';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Datos del producto')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('categoria_id')
                            ->label('Categoría')
                            ->relationship('categoria', 'nombre', fn (Builder $query): Builder => $query->orderBy('orden'))
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\TextInput::make('orden')
                            ->label('Orden')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(fn (): int => ((int) Producto::query()->max('orden')) + 1)
                            ->helperText('También podés arrastrar filas en el listado.'),

                        Forms\Components\TextInput::make('nombre')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(160)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set): void {
                                if ($operation === 'create' && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        Forms\Components\TextInput::make('slug')
                            ->label('Slug (URL)')
                            ->required()
                            ->maxLength(180)
                            ->unique(ignoreRecord: true)
                            ->helperText('Se genera automáticamente desde el nombre.'),

                        Forms\Components\Textarea::make('descripcion')
                            ->label('Descripción corta (opcional)')
                            ->rows(3)
                            ->maxLength(255)
                            ->helperText('Máximo 255 caracteres.')
                            ->placeholder('Ingredientes, detalles o qué incluye...')
                            ->columnSpanFull(),

                        Forms\Components\Toggle::make('disponible')
                            ->label('Disponible')
                            ->default(true)
                            ->helperText('Si lo desactivás, aparece como "Agotado" y no se puede agregar al carrito.'),

                        Forms\Components\Toggle::make('destacado')
                            ->label('Destacado')
                            ->default(false)
                            ->helperText('Se resalta en la parte superior del catálogo.'),

                        Forms\Components\FileUpload::make('imagen')
                            ->label('Foto del producto (opcional)')
                            ->disk('public')
                            ->directory('productos')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios(['4:3'])
                            ->imageCropAspectRatio('4:3')
                            ->maxSize(5120)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->saveUploadedFileUsing(
                                fn (TemporaryUploadedFile $file): string => app(ImageService::class)
                                    ->guardarDesdeUploadedFile($file, 'productos')
                            )
                            ->helperText('Arrastrá una foto del celular (máx. 5 MB). Se recorta en 4:3 y genera versiones WebP livianas (400px y 900px).')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Presentaciones y precios')
                    ->description('Todo producto debe tener al menos una presentación. Los precios son enteros en pesos ARS (sin centavos).')
                    ->schema([
                        Forms\Components\Repeater::make('presentaciones')
                            ->label('Presentaciones')
                            ->relationship()
                            ->orderColumn('orden')
                            ->reorderable()
                            ->minItems(1)
                            ->defaultItems(1)
                            ->addActionLabel('Agregar presentación')
                            ->columns(3)
                            ->itemLabel(fn (array $state): ?string => filled($state['nombre'] ?? null)
                                ? $state['nombre'] . (filled($state['precio'] ?? null) ? ' — ' . formato_ars($state['precio']) : '')
                                : 'Nueva presentación')
                            ->schema([
                                Forms\Components\TextInput::make('nombre')
                                    ->label('Presentación')
                                    ->required()
                                    ->maxLength(80)
                                    ->placeholder('Ej: Docena, 1/2 docena, Único, Kg')
                                    ->datalist([
                                        'Docena',
                                        '1/2 docena',
                                        'Único',
                                        'Unidad',
                                        'Kg',
                                        '1/2 kg',
                                    ]),

                                Forms\Components\TextInput::make('precio')
                                    ->label('Precio (ARS)')
                                    ->required()
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->prefix('$')
                                    ->placeholder('10500'),

                                Forms\Components\Toggle::make('disponible')
                                    ->label('Disponible')
                                    ->default(true)
                                    ->inline(false),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['categoria', 'presentaciones']))
            ->defaultSort('orden')
            ->reorderable('orden')
            ->columns([
                Tables\Columns\ViewColumn::make('imagen')
                    ->label('Foto')
                    ->view('filament.tables.columns.producto-foto'),

                Tables\Columns\TextColumn::make('nombre')
                    ->label('Producto')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn (Producto $record): ?string => filled($record->descripcion)
                        ? Str::limit($record->descripcion, 60)
                        : null),

                Tables\Columns\TextColumn::make('categoria.nombre')
                    ->label('Categoría')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('presentaciones_resumen')
                    ->label('Presentaciones y precios')
                    ->state(function (Producto $record): string {
                        return $record->presentaciones
                            ->map(function ($p): string {
                                $texto = $p->nombre . ': ' . formato_ars($p->precio);

                                return $p->disponible ? $texto : $texto . ' (Agot.)';
                            })
                            ->implode(' · ');
                    })
                    ->wrap(),

                Tables\Columns\ToggleColumn::make('disponible')
                    ->label('Disponible'),

                Tables\Columns\ToggleColumn::make('destacado')
                    ->label('Destacado'),
            ])
            ->filters([
                Tables\Filters\Filter::make('sin_foto')
                    ->label('Sin foto')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->sinFoto()),

                Tables\Filters\SelectFilter::make('categoria_id')
                    ->label('Categoría')
                    ->relationship('categoria', 'nombre', fn (Builder $query): Builder => $query->orderBy('orden'))
                    ->preload(),

                Tables\Filters\TernaryFilter::make('disponible')
                    ->label('Disponibilidad')
                    ->trueLabel('Solo disponibles')
                    ->falseLabel('Solo agotados'),

                Tables\Filters\TernaryFilter::make('destacado')
                    ->label('Destacados')
                    ->trueLabel('Solo destacados')
                    ->falseLabel('No destacados'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        $sinFoto = Producto::query()->sinFoto()->count();

        return $sinFoto > 0 ? $sinFoto . ' sin foto' : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProductos::route('/'),
            'create' => Pages\CreateProducto::route('/create'),
            'edit' => Pages\EditProducto::route('/{record}/edit'),
        ];
    }
}
