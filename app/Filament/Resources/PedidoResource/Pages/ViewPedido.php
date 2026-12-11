<?php

namespace App\Filament\Resources\PedidoResource\Pages;

use App\Filament\Resources\PedidoResource;
use App\Models\Pedido;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewPedido extends ViewRecord
{
    protected static string $resource = PedidoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('contactar_whatsapp')
                ->label('Contactar por WhatsApp')
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->color('success')
                ->visible(fn (): bool => PedidoResource::urlWhatsappCliente($this->record) !== '')
                ->url(fn (): string => PedidoResource::urlWhatsappCliente($this->record), shouldOpenInNewTab: true),

            Actions\Action::make('cambiar_estado')
                ->label('Cambiar estado')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->form([
                    Forms\Components\Select::make('estado')
                        ->label('Nuevo estado')
                        ->options(Pedido::ESTADOS)
                        ->default(fn (): string => $this->record->estado)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $this->record->update(['estado' => $data['estado']]);
                    $this->refreshFormData(['estado']);

                    Notification::make()
                        ->title('Estado actualizado a ' . (Pedido::ESTADOS[$data['estado']] ?? $data['estado']))
                        ->success()
                        ->send();
                }),
        ];
    }
}
