@props([
    'configuracion' => null,
    'size' => 'w-11 h-11',
])

@php
    $config = $configuracion ?? \App\Models\Configuracion::actual();
    $logoUrl = $config->logoUrl();
@endphp

@if ($logoUrl)
    <img
        src="{{ $logoUrl }}"
        alt="{{ $config->nombre_negocio }}"
        {{ $attributes->merge(['class' => $size . ' rounded-2xl object-cover shadow-sm ring-1 ring-sage-200 bg-sage-500 shrink-0']) }}
    />
@else
    <div
        {{ $attributes->merge(['class' => $size . ' rounded-2xl bg-sage-500 flex items-center justify-center shadow-sm p-1.5 shrink-0']) }}
        aria-label="{{ $config->nombre_negocio }}"
    >
        {{-- Emblema SVG artesanal de la olla terracota con hojas --}}
        <svg viewBox="0 0 64 64" class="w-full h-full" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M22 18C26 11 36 10 44 13" stroke="#9EC164" stroke-width="2.2" stroke-linecap="round"/>
            <ellipse cx="27" cy="12" rx="3" ry="1.6" transform="rotate(-25 27 12)" fill="#9EC164"/>
            <ellipse cx="34" cy="10.5" rx="3" ry="1.6" transform="rotate(-10 34 10.5)" fill="#9EC164"/>
            <ellipse cx="41" cy="11.5" rx="3" ry="1.6" transform="rotate(15 41 11.5)" fill="#9EC164"/>
            <path d="M12 31C8 31 7 37 12 39" stroke="#A8643B" stroke-width="4" stroke-linecap="round"/>
            <path d="M52 31C56 31 57 37 52 39" stroke="#A8643B" stroke-width="4" stroke-linecap="round"/>
            <path d="M13 30H51V42C51 50 43 55 32 55C21 55 13 50 13 42V30Z" fill="#A8643B"/>
            <ellipse cx="32" cy="30" rx="19" ry="7.5" fill="#2A3623"/>
            <ellipse cx="32" cy="30.5" rx="16" ry="5.5" fill="#B5754A"/>
            <circle cx="25" cy="29.5" r="3" fill="#F6D983"/>
            <circle cx="35" cy="31.5" r="3.2" fill="#F6D983"/>
            <circle cx="40" cy="28.5" r="2.3" fill="#FAF5E8"/>
            <circle cx="29" cy="32.5" r="2.4" fill="#6E4427"/>
            <ellipse cx="32" cy="27.5" rx="2.5" ry="1.3" fill="#657856"/>
        </svg>
    </div>
@endif
