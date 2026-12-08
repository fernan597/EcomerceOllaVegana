<?php

namespace App\Filament\Resources\PresentacionResource\Pages;

use App\Filament\Pages\ActualizarPreciosPage;
use App\Filament\Resources\PresentacionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPresentaciones extends ListRecords
{
    protected static string $resource = PresentacionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('ir_actualizacion_masiva')
                ->label('Actualización masiva con vista previa')
                ->icon('heroicon-o-currency-dollar')
                ->color('warning')
                ->url(fn (): string => ActualizarPreciosPage::getUrl()),
        ];
    }
}
