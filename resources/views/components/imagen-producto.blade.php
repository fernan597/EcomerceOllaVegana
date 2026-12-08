@props([
    'producto',
    'size' => 400,
    'lazy' => true,
    'configuracion' => null,
])

@php
    $url = $producto->urlImagen($size);
    $config = $configuracion ?? \App\Models\Configuracion::actual();
    $agotado = ! $producto->estaDisponibleParaCompra();
@endphp

<div {{ $attributes->merge(['class' => 'relative aspect-[4/3] w-full overflow-hidden bg-sage-100']) }}>
    @if ($url)
        <img
            src="{{ $url }}"
            alt="{{ $producto->nombre }}"
            @if ($lazy) loading="lazy" @endif
            decoding="async"
            class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105 {{ $agotado ? 'opacity-65 grayscale-[35%]' : '' }}"
        />
    @else
        {{-- Placeholder con identidad de marca (fondo sage, patrón sutil, emblema olla terracota y nombre en Fraunces) --}}
        <div
            class="relative flex h-full w-full flex-col items-center justify-center p-5 text-center bg-gradient-to-br from-sage-600 via-sage-700 to-sage-800 {{ $agotado ? 'opacity-75' : '' }}"
        >
            <div class="pointer-events-none absolute inset-0 opacity-15" style="background-image: radial-gradient(#F8EFC4 1px, transparent 1px); background-size: 20px 20px;"></div>

            <x-logo :configuracion="$config" size="w-12 h-12 mb-2.5 ring-2 ring-cream-300/30" />

            <span class="relative z-10 line-clamp-2 font-serif text-base sm:text-lg font-bold leading-snug text-cream-300 px-2">
                {{ $producto->nombre }}
            </span>

            @if ($producto->categoria?->nota)
                <span class="relative z-10 mt-1.5 rounded-full bg-cream-300/15 border border-cream-300/25 px-2.5 py-0.5 text-[11px] font-semibold tracking-wide text-cream-100">
                    {{ $producto->categoria->nota }}
                </span>
            @endif
        </div>
    @endif

    @if ($agotado)
        <div class="absolute inset-0 flex items-center justify-center bg-sage-900/45 backdrop-blur-[1px]">
            <span class="rounded-full bg-sage-900/90 border border-cream-300/20 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-cream-100 shadow">
                Agotado
            </span>
        </div>
    @elseif ($producto->destacado)
        <span class="absolute top-3 left-3 inline-flex items-center gap-1 rounded-full bg-terracotta-500 px-2.5 py-1 text-[11px] font-bold text-white shadow-sm">
            ★ Destacado
        </span>
    @endif
</div>
