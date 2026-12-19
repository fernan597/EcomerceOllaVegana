@props([
    'producto',
    'configuracion' => null,
])

@php
    $config = $configuracion ?? \App\Models\Configuracion::actual();
    $presentaciones = $producto->presentaciones;
    $primeraDisponible = $presentaciones->first(fn ($p) => $p->disponible) ?? $presentaciones->first();
    $agotado = ! $producto->estaDisponibleParaCompra();

    $payload = [
        'id' => $producto->id,
        'nombre' => $producto->nombre,
        'slug' => $producto->slug,
        'url' => route('catalogo.show', $producto->slug),
        'categoria' => $producto->categoria?->nombre,
        'categoria_nota' => $producto->categoria?->nota,
        'descripcion' => $producto->descripcion,
        'disponible' => $producto->disponible,
        'destacado' => $producto->destacado,
        'imagen_400' => $producto->urlImagen(400),
        'imagen_900' => $producto->urlImagen(900),
        'presentaciones' => $presentaciones->map(fn ($p) => [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'precio' => (int) $p->precio,
            'precio_formateado' => formato_ars($p->precio),
            'disponible' => (bool) $p->disponible,
        ])->values()->all(),
    ];
@endphp

<article
    x-data="{
        producto: @js($payload),
        presentacionId: {{ $primeraDisponible?->id ?? 'null' }},
        cantidad: 1,
        agregado: false,
        get presentacionActual() {
            return this.producto.presentaciones.find(p => p.id === this.presentacionId) || this.producto.presentaciones[0] || null;
        },
        get maxCantidad() {
            return this.$store?.cart ? this.$store.cart.maxCantidad : 15;
        },
        get enCarritoActual() {
            if (!this.$store?.cart || !this.presentacionActual) return 0;
            return this.$store.cart.cantidadDeItem(this.producto.id, this.presentacionActual.id);
        },
        get restante() {
            return Math.max(0, this.maxCantidad - this.enCarritoActual);
        },
        get sinCupo() {
            return this.restante <= 0;
        },
        get puedeAgregar() {
            return this.producto.disponible && this.presentacionActual && this.presentacionActual.disponible && !this.sinCupo;
        },
        agregar() {
            if (!this.puedeAgregar) return;
            const cantidadAEnviar = Math.min(this.cantidad, this.restante);
            if (cantidadAEnviar <= 0) return;
            const item = {
                producto_id: this.producto.id,
                presentacion_id: this.presentacionActual.id,
                nombre_producto: this.producto.nombre,
                nombre_presentacion: this.presentacionActual.nombre,
                precio: this.presentacionActual.precio,
                cantidad: cantidadAEnviar,
                imagen: this.producto.imagen_400,
                slug: this.producto.slug,
            };
            let ok = true;
            if (window.Alpine && Alpine.store('cart')) {
                ok = Alpine.store('cart').agregar(item);
            } else {
                this.$dispatch('olla:add-to-cart', item);
            }
            if (!ok) return;
            this.cantidad = 1;
            this.agregado = true;
            setTimeout(() => this.agregado = false, 1300);
        },
        abrirDetalle() {
            this.$dispatch('olla:open-product', this.producto);
        }
    }"
    x-effect="if (restante > 0 && cantidad > restante) cantidad = restante"
    {{ $attributes->merge(['class' => 'group flex flex-col overflow-hidden rounded-2xl sm:rounded-3xl border border-cream-200 bg-cream-50 shadow-card hover:shadow-soft hover:border-sage-300/80 transition-all duration-300']) }}
>
    {{-- Foto 4:3 + botón ojo vista rápida --}}
    <div class="relative">
        <a
            href="{{ route('catalogo.show', $producto->slug) }}"
            @click.prevent="abrirDetalle()"
            class="block focus:outline-none"
            aria-label="Ver detalle de {{ $producto->nombre }}"
        >
            <x-imagen-producto :producto="$producto" :size="400" :configuracion="$config" />
        </a>

        <button
            type="button"
            @click.stop="abrirDetalle()"
            aria-label="Vista rápida de {{ $producto->nombre }}"
            class="hidden sm:flex absolute bottom-3 right-3 h-10 w-10 rounded-full bg-cream-50/95 text-sage-800 hover:bg-sage-500 hover:text-white items-center justify-center shadow-sm transition"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            </svg>
        </button>
    </div>

    <div class="flex flex-1 min-w-0 flex-col p-2.5 sm:p-5">
        {{-- Categoría, indicador en pedido y título --}}
        <div class="mb-2 sm:mb-3">
            <div class="flex items-center justify-between gap-1.5">
                <span class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-sage-600 truncate">
                    {{ $producto->categoria?->nombre }}
                </span>
                <span
                    x-show="$store.cart && $store.cart.cantidadDeProducto(producto.id) > 0"
                    x-cloak
                    class="shrink-0 rounded-full bg-sage-100 border border-sage-200 px-1.5 sm:px-2 py-0.5 text-[10px] font-bold text-sage-800"
                >
                    <span class="hidden sm:inline">En tu pedido: </span><span x-text="$store.cart ? $store.cart.cantidadDeProducto(producto.id) : 0"></span>
                </span>
            </div>

            <a
                href="{{ route('catalogo.show', $producto->slug) }}"
                @click.prevent="abrirDetalle()"
                class="mt-0.5 block font-serif text-sm sm:text-lg font-bold leading-snug text-sage-900 group-hover:text-terracotta-600 transition-colors line-clamp-2 break-words"
            >
                {{ $producto->nombre }}
            </a>

            @if (filled($producto->descripcion))
                <p class="hidden sm:block mt-1.5 line-clamp-2 text-xs leading-relaxed text-sage-700 break-words [overflow-wrap:anywhere]">
                    {{ $producto->descripcion }}
                </p>
            @endif
        </div>

        {{-- Presentaciones y precio siempre con unidad --}}
        <div class="mt-auto pt-2 sm:pt-3 border-t border-sage-100">
            @if ($presentaciones->count() > 1)
                {{-- Mobile: selector compacto de presentación + precio activo con unidad --}}
                <div class="sm:hidden mb-2 space-y-1.5">
                    <div class="flex flex-wrap gap-1" role="radiogroup" aria-label="Presentaciones de {{ $producto->nombre }}">
                        @foreach ($presentaciones as $pres)
                            <button
                                type="button"
                                @if (! $pres->disponible || ! $producto->disponible) disabled @endif
                                @click="presentacionId = {{ $pres->id }}"
                                :class="presentacionId === {{ $pres->id }}
                                    ? 'border-sage-500 bg-sage-500 text-white'
                                    : 'border-sage-200 bg-cream-50 text-sage-800'"
                                class="rounded-full border px-2 py-1 text-[11px] font-semibold leading-none transition disabled:opacity-45 disabled:line-through"
                            >
                                {{ $pres->nombre }}
                            </button>
                        @endforeach
                    </div>
                    <div class="flex items-baseline gap-1 flex-wrap" x-show="presentacionActual">
                        <span class="font-serif text-base font-bold text-terracotta-600" x-text="presentacionActual ? presentacionActual.precio_formateado : ''"></span>
                        <span class="text-[11px] font-semibold text-sage-700" x-text="presentacionActual ? 'x ' + presentacionActual.nombre : ''"></span>
                    </div>
                </div>

                {{-- Desktop: chips completos con precio incluido --}}
                <div class="hidden sm:flex mb-3.5 flex-wrap gap-1.5" role="radiogroup" aria-label="Presentaciones de {{ $producto->nombre }}">
                    @foreach ($presentaciones as $pres)
                        <button
                            type="button"
                            @if (! $pres->disponible || ! $producto->disponible) disabled @endif
                            @click="presentacionId = {{ $pres->id }}"
                            :class="presentacionId === {{ $pres->id }}
                                ? 'border-sage-500 bg-sage-500 text-white shadow-sm'
                                : 'border-sage-200 bg-cream-50 text-sage-800 hover:border-sage-400 hover:bg-sage-50'"
                            class="inline-flex min-h-[36px] items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-45 disabled:line-through"
                        >
                            <span>{{ $pres->nombre }}</span>
                            <span
                                :class="presentacionId === {{ $pres->id }} ? 'text-honey-200' : 'text-terracotta-600'"
                                class="font-bold"
                            >
                                {{ formato_ars($pres->precio) }}
                            </span>
                            @if (! $pres->disponible)
                                <span class="text-[10px]">(Agotado)</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            @elseif ($primeraDisponible)
                <div class="mb-2 sm:mb-3.5 flex items-baseline justify-between gap-1.5 flex-wrap">
                    <div class="flex items-baseline gap-1 flex-wrap">
                        <span class="font-serif text-base sm:text-xl font-bold text-terracotta-600">
                            {{ formato_ars($primeraDisponible->precio) }}
                        </span>
                        @if (mb_strtolower($primeraDisponible->nombre) !== 'único' && mb_strtolower($primeraDisponible->nombre) !== 'unico')
                            <span class="text-[11px] sm:text-xs font-semibold text-sage-700">
                                x {{ $primeraDisponible->nombre }}
                            </span>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Selector de cantidad +/- (desktop) y botón Agregar táctil >= 44px --}}
            @if ($agotado)
                <button
                    type="button"
                    disabled
                    class="w-full min-h-[44px] cursor-not-allowed rounded-full bg-sage-100 py-2.5 text-center text-xs font-semibold text-sage-600"
                >
                    Agotado
                </button>
            @else
                <div class="flex items-center gap-2">
                    <div class="hidden sm:inline-flex items-center rounded-full border border-sage-200 bg-cream-100" :class="sinCupo ? 'opacity-50' : ''">
                        <button
                            type="button"
                            @click="if (cantidad > 1) cantidad--"
                            :disabled="sinCupo || cantidad <= 1"
                            class="flex h-11 w-11 items-center justify-center rounded-l-full text-base font-bold text-sage-700 hover:text-terracotta-600 active:bg-cream-200 transition disabled:opacity-35 disabled:cursor-not-allowed"
                            aria-label="Restar cantidad"
                        >
                            −
                        </button>
                        <span
                            x-text="sinCupo ? 0 : cantidad"
                            class="w-7 text-center text-sm font-bold text-sage-900 select-none"
                        >1</span>
                        <button
                            type="button"
                            @click="if (cantidad < restante) cantidad++"
                            :disabled="sinCupo || cantidad >= restante"
                            class="flex h-11 w-11 items-center justify-center rounded-r-full text-base font-bold text-sage-700 hover:text-terracotta-600 active:bg-cream-200 transition disabled:opacity-35 disabled:cursor-not-allowed"
                            aria-label="Sumar cantidad"
                        >
                            +
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="agregar()"
                        :disabled="!puedeAgregar"
                        :class="sinCupo
                            ? 'bg-sage-200 text-sage-700'
                            : (agregado
                                ? 'bg-emerald-700 text-white ring-2 ring-emerald-200'
                                : 'bg-terracotta-500 hover:bg-terracotta-600 text-white')"
                        class="flex-1 inline-flex h-11 items-center justify-center gap-1.5 rounded-full px-3 sm:px-4 text-xs sm:text-sm font-semibold shadow-sm active:scale-95 transition disabled:cursor-not-allowed disabled:opacity-75 disabled:active:scale-100"
                    >
                        <span x-show="!sinCupo && !agregado">+ Agregar</span>
                        <span x-show="!sinCupo && agregado" x-cloak>✓ Agregado</span>
                        <span x-show="sinCupo" x-cloak>Máx. (<span x-text="maxCantidad"></span>)</span>
                    </button>
                </div>
            @endif
        </div>
    </div>
</article>
