<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="generarVistaPrevia" class="space-y-4">
            {{ $this->form }}

            <div class="flex flex-wrap items-center gap-3">
                <x-filament::button type="submit" icon="heroicon-o-eye" color="warning">
                    Ver vista previa
                </x-filament::button>

                @if ($this->tieneVistaPrevia && count($this->vistaPrevia) > 0)
                    {{ $this->aplicarCambiosAction }}
                @endif
            </div>
        </form>

        {{-- Tabla de vista previa antes de aplicar --}}
        @if ($this->tieneVistaPrevia)
            <x-filament::section>
                <x-slot name="heading">
                    Vista previa ({{ count($this->vistaPrevia) }} presentaciones)
                </x-slot>
                <x-slot name="description">
                    Revisá los nuevos precios antes de confirmar. Todavía no se modificó ningún valor en la tienda.
                </x-slot>

                @if (count($this->vistaPrevia) === 0)
                    <p class="text-sm text-gray-500">No se encontraron presentaciones para el criterio elegido.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm divide-y divide-gray-200 dark:divide-gray-700">
                            <thead>
                                <tr class="text-xs uppercase text-gray-500">
                                    <th class="py-2 pr-4">Categoría</th>
                                    <th class="py-2 pr-4">Producto</th>
                                    <th class="py-2 pr-4">Presentación</th>
                                    <th class="py-2 pr-4 text-right">Precio actual</th>
                                    <th class="py-2 pr-4 text-right">Precio nuevo</th>
                                    <th class="py-2 text-right">Diferencia</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach ($this->vistaPrevia as $fila)
                                    <tr>
                                        <td class="py-2 pr-4 text-gray-500">{{ $fila['categoria'] }}</td>
                                        <td class="py-2 pr-4 font-medium">{{ $fila['producto'] }}</td>
                                        <td class="py-2 pr-4">{{ $fila['presentacion'] }}</td>
                                        <td class="py-2 pr-4 text-right text-gray-500">{{ formato_ars($fila['precio_actual']) }}</td>
                                        <td class="py-2 pr-4 text-right font-bold">{{ formato_ars($fila['precio_nuevo']) }}</td>
                                        <td class="py-2 text-right font-semibold {{ $fila['diferencia'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                            {{ $fila['diferencia'] >= 0 ? '+' : '-' }}{{ formato_ars(abs($fila['diferencia'])) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        @endif

        {{-- Historial de cambios masivos --}}
        <x-filament::section>
            <x-slot name="heading">Historial de actualizaciones masivas</x-slot>

            @if ($this->historial->isEmpty())
                <p class="text-sm text-gray-500">Todavía no se aplicaron cambios masivos de precio.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm divide-y divide-gray-200 dark:divide-gray-700">
                        <thead>
                            <tr class="text-xs uppercase text-gray-500">
                                <th class="py-2 pr-4">Fecha</th>
                                <th class="py-2 pr-4">Alcance</th>
                                <th class="py-2 pr-4">Porcentaje</th>
                                <th class="py-2 pr-4">Redondeo</th>
                                <th class="py-2 pr-4">Afectadas</th>
                                <th class="py-2">Usuario</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($this->historial as $registro)
                                <tr>
                                    <td class="py-2 pr-4 whitespace-nowrap">{{ $registro->created_at?->format('d/m/Y H:i') }}</td>
                                    <td class="py-2 pr-4">{{ $registro->categoria?->nombre ?? 'Todo el catálogo / Selección' }}</td>
                                    <td class="py-2 pr-4 font-semibold {{ $registro->porcentaje >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $registro->porcentaje >= 0 ? '+' : '' }}{{ number_format($registro->porcentaje, 1, ',', '.') }}%
                                    </td>
                                    <td class="py-2 pr-4">${{ $registro->redondeo }}</td>
                                    <td class="py-2 pr-4">{{ $registro->presentaciones_afectadas }}</td>
                                    <td class="py-2">{{ $registro->user?->name ?? 'Sistema' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
