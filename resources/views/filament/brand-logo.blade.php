@php
    $config = \App\Models\Configuracion::actual();
    $logoUrl = $config->logoUrl();
@endphp

@if ($logoUrl)
    <img
        src="{{ $logoUrl }}"
        alt="{{ $config->nombre_negocio }}"
        class="h-full w-auto object-contain mx-auto"
    />
@else
    <span class="text-lg font-bold tracking-tight text-gray-900 dark:text-white">
        {{ $config->nombre_negocio }}
    </span>
@endif
