<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoriaResource\Pages;
use App\Models\Categoria;
use App\Services\ImageService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class CategoriaResource extends Resource
{
    protected static ?string $model = Categoria::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationGroup = 'Catálogo';

    protected static ?string $modelLabel = 'Categoría';

    protected static ?string $pluralModelLabel = 'Categorías';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Datos de la categoría')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('nombre')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set): void {
                                if ($operation === 'create' && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        Forms\Components\TextInput::make('slug')
                            ->label('Slug (URL)')
                            ->required()
                            ->maxLength(140)
                            ->unique(ignoreRecord: true)
                            ->helperText('Se genera automáticamente desde el nombre.'),

                        Forms\Components\TextInput::make('nota')
                            ->label('Nota opcional')
                            ->maxLength(80)
                            ->placeholder('Ej: 350cc, 250cc')
                            ->helperText('Se muestra junto al título de la categoría en el catálogo.'),

                        Forms\Components\TextInput::make('orden')
                            ->label('Orden')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(fn (): int => ((int) Categoria::query()->max('orden')) + 1)
                            ->helperText('También podés arrastrar filas en el listado.'),

                        Forms\Components\Toggle::make('activa')
                            ->label('Categoría activa')
                            ->default(true)
                            ->helperText('Si la desactivás, no se muestra en la tienda.')
                            ->columnSpanFull(),

                        Forms\Components\FileUpload::make('imagen_respaldo')
                            ->label('Imagen de respaldo (opcional)')
                            ->disk('public')
                            ->directory('categorias')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios(['4:3'])
                            ->imageCropAspectRatio('4:3')
                            ->maxSize(5120)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->saveUploadedFileUsing(
                                fn (TemporaryUploadedFile $file): string => app(ImageService::class)
                                    ->guardarDesdeUploadedFile($file, 'categorias')
                            )
                            ->helperText('Se usa automáticamente para los productos de esta categoría que todavía no tienen foto propia. Máximo 5 MB; se convierte a WebP (400px y 900px).')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('orden')
            ->reorderable('orden')
            ->columns([
                Tables\Columns\ImageColumn::make('imagen_respaldo')
                    ->label('Respaldo')
                    ->disk('public')
                    ->width(64)
                    ->height(48)
                    ->extraImgAttributes(['class' => 'rounded object-cover'])
                    ->defaultImageUrl(fn (): ?string => null)
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('nombre')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),

                Tables\Columns\TextColumn::make('nota')
                    ->label('Nota')
                    ->badge()
                    ->color('warning')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('productos_count')
                    ->label('Productos')
                    ->counts('productos')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                Tables\Columns\ToggleColumn::make('activa')
                    ->label('Activa'),

                Tables\Columns\TextColumn::make('orden')
                    ->label('Orden')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('activa')
                    ->label('Estado')
                    ->trueLabel('Solo activas')
                    ->falseLabel('Solo inactivas'),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategorias::route('/'),
            'create' => Pages\CreateCategoria::route('/create'),
            'edit' => Pages\EditCategoria::route('/{record}/edit'),
        ];
    }
}
