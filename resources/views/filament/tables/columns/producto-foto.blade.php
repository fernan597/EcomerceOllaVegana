@php
    /** @var \App\Models\Producto $record */
    $record = $getRecord();
    $thumbPropia = \App\Models\Categoria::resolverUrlImagenVariante($record->imagen, 400);
@endphp

<div class="py-1">
    @if ($thumbPropia)
        <img
            src="{{ $thumbPropia }}"
            alt="{{ $record->nombre }}"
            loading="lazy"
            class="h-12 w-16 rounded-md object-cover border border-gray-200 dark:border-gray-700"
        />
    @else
        <span
            class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-1 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/25 dark:bg-amber-400/10 dark:text-amber-300"
            title="Este producto todavía no tiene foto propia"
        >
            <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-4 w-4 text-amber-600 dark:text-amber-400" />
            <span>Sin foto</span>
        </span>
    @endif
</div>
