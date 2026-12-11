@props([
    'producto',
    'size' => 400,
    'lazy' => true,
    'configuracion' => null,
    'mostrarBadgeDestacado' => true,
    'compacto' => true,
])

@php
    $url = $producto->urlImagen($size);
    $agotado = ! $producto->estaDisponibleParaCompra();
    $slugCat = $producto->categoria?->slug ?? 'otros';

    $tema = match ($slugCat) {
        'empanadas' => ['bg' => 'from-honey-50 via-honey-100/80 to-cream-200', 'ring' => 'border-honey-200', 'iconColor' => 'text-terracotta-500', 'icon' => 'empanada'],
        'pizzas' => ['bg' => 'from-terracotta-50 via-cream-100 to-honey-100/70', 'ring' => 'border-terracotta-200', 'iconColor' => 'text-terracotta-500', 'icon' => 'pizza'],
        'hamburguesas' => ['bg' => 'from-sage-50 via-sage-100/80 to-cream-100', 'ring' => 'border-sage-200', 'iconColor' => 'text-sage-600', 'icon' => 'burger'],
        'milanesas' => ['bg' => 'from-cream-100 via-honey-50 to-sage-100/70', 'ring' => 'border-honey-200', 'iconColor' => 'text-sage-600', 'icon' => 'plate'],
        'bifes' => ['bg' => 'from-terracotta-50/80 via-cream-100 to-sage-50', 'ring' => 'border-terracotta-100', 'iconColor' => 'text-terracotta-600', 'icon' => 'plate'],
        'nuggets' => ['bg' => 'from-honey-50 via-cream-100 to-terracotta-50', 'ring' => 'border-honey-200', 'iconColor' => 'text-honey-500', 'icon' => 'sparkles'],
        'salchichas-y-chorizos', 'parrillada' => ['bg' => 'from-terracotta-100/70 via-terracotta-50 to-honey-100/70', 'ring' => 'border-terracotta-200', 'iconColor' => 'text-terracotta-600', 'icon' => 'flame'],
        'sandwiches-de-miga' => ['bg' => 'from-cream-50 via-cream-100 to-sage-100/70', 'ring' => 'border-sage-200', 'iconColor' => 'text-sage-600', 'icon' => 'sandwich'],
        'tofu' => ['bg' => 'from-sage-50 via-cream-50 to-sage-100/80', 'ring' => 'border-sage-200', 'iconColor' => 'text-sage-600', 'icon' => 'leaf'],
        'escabeches' => ['bg' => 'from-honey-100/70 via-cream-50 to-sage-100/70', 'ring' => 'border-honey-200', 'iconColor' => 'text-terracotta-500', 'icon' => 'jar'],
        'humus' => ['bg' => 'from-cream-100 via-honey-50 to-cream-200', 'ring' => 'border-honey-200', 'iconColor' => 'text-sage-600', 'icon' => 'bowl'],
        default => ['bg' => 'from-cream-100 via-sage-50 to-cream-200/80', 'ring' => 'border-cream-300', 'iconColor' => 'text-sage-600', 'icon' => 'leaf'],
    };

    $alturaClase = $compacto ? 'h-32 sm:h-36' : 'aspect-[4/3]';
@endphp

<div {{ $attributes->merge(['class' => 'relative w-full overflow-hidden bg-cream-100 ' . $alturaClase]) }}>
    @if ($url)
        <img
            src="{{ $url }}"
            alt="{{ $producto->nombre }}"
            @if ($lazy) loading="lazy" @endif
            decoding="async"
            class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105 {{ $agotado ? 'opacity-65 grayscale-[35%]' : '' }}"
        />
    @else
        {{-- Placeholder limpio y compacto: solo ícono artesanal por categoría, sin duplicar texto --}}
        <div
            class="relative flex h-full w-full items-center justify-center bg-gradient-to-br {{ $tema['bg'] }} {{ $agotado ? 'opacity-70' : '' }}"
        >
            <div class="pointer-events-none absolute inset-0 opacity-35" style="background-image: radial-gradient(rgba(107,142,78,0.18) 1px, transparent 1px); background-size: 16px 16px;"></div>

            <div class="relative z-10 flex h-14 w-14 items-center justify-center rounded-2xl bg-cream-50/90 border {{ $tema['ring'] }} shadow-xs {{ $tema['iconColor'] }}">
                @switch($tema['icon'])
                    @case('empanada')
                        <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 20C5 13 10 8 16 8C22 8 27 13 27 20C27 22 25 23 23 23H9C7 23 5 22 5 20Z"/>
                            <path d="M8 14C10 12 12 13 14 11C16 13 18 11 20 13C22 12 24 14 25 16"/>
                        </svg>
                        @break
                    @case('pizza')
                        <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 5L27 25C20 27.5 12 27.5 5 25L16 5Z"/>
                            <circle cx="15" cy="17" r="1.5" fill="currentColor"/>
                            <circle cx="19" cy="21" r="1.5" fill="currentColor"/>
                            <circle cx="12" cy="21" r="1.2" fill="currentColor"/>
                        </svg>
                        @break
                    @case('burger')
                        <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 15C6 10.5 10.5 8 16 8C21.5 8 26 10.5 26 15H6Z"/>
                            <path d="M5 19H27"/>
                            <path d="M7 22H25C25 24 23.5 25 21.5 25H10.5C8.5 25 7 24 7 22Z"/>
                        </svg>
                        @break
                    @case('flame')
                        <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 5C19 10 24 13 24 19C24 23.4 20.4 27 16 27C11.6 27 8 23.4 8 19C8 15 10.5 12 12.5 10C12.5 12.5 14 14 15.5 14C14.5 10.5 15 7.5 16 5Z"/>
                        </svg>
                        @break
                    @case('jar')
                        <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="10" y="6" width="12" height="3" rx="1"/>
                            <path d="M9 12C9 10.3 10.3 9 12 9H20C21.7 9 23 10.3 23 12V23C23 25.2 21.2 27 19 27H13C10.8 27 9 25.2 9 23V12Z"/>
                            <path d="M12 17H20"/>
                        </svg>
                        @break
                    @case('bowl')
                        <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 16H27C27 22 22.5 26 16 26C9.5 26 5 22 5 16Z"/>
                            <path d="M11 12C12 10 14 10 15 12"/>
                            <path d="M17 12C18 10 20 10 21 12"/>
                        </svg>
                        @break
                    @case('sandwich')
                        <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 21L16 8L26 21H6Z"/>
                            <path d="M8 24H24"/>
                        </svg>
                        @break
                    @case('plate')
                        <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="16" cy="16" r="10"/>
                            <circle cx="16" cy="16" r="6"/>
                        </svg>
                        @break
                    @default
                        <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M8 24C8 14 15 8 25 8C25 18 19 24 8 24Z"/>
                            <path d="M8 24L17 15"/>
                        </svg>
                @endswitch
            </div>
        </div>
    @endif

    @if ($agotado)
        <div class="absolute inset-0 flex items-center justify-center bg-sage-900/45 backdrop-blur-[1px]">
            <span class="rounded-full bg-sage-900/90 border border-cream-200/30 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-cream-50 shadow">
                Agotado
            </span>
        </div>
    @elseif ($mostrarBadgeDestacado && $producto->destacado)
        <span class="absolute top-2.5 left-2.5 inline-flex items-center gap-1 rounded-full bg-honey-400 px-2.5 py-0.5 text-[11px] font-bold text-sage-900 shadow-sm">
            ★ Destacado
        </span>
    @endif
</div>
