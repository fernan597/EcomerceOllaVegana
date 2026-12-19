@php
    $presentaciones = $producto->presentaciones;
    $primeraDisponible = $presentaciones->first(fn ($p) => $p->disponible) ?? $presentaciones->first();
    $agotado = ! $producto->estaDisponibleParaCompra();

    $precioMin = $presentaciones->min('precio');
    $precioMax = $presentaciones->max('precio');
    $resumenPrecio = $precioMin === $precioMax
        ? formato_ars($precioMin)
        : 'Desde ' . formato_ars($precioMin);

    $metaDesc = filled($producto->descripcion)
        ? $producto->descripcion . ' · ' . $resumenPrecio . ' · Envíos a coordinar.'
        : $producto->nombre . ' (' . $producto->categoria?->nombre . ') · ' . $resumenPrecio . ' · Comidas congeladas 100% veganas. Envíos a coordinar.';

    $ogImg = $producto->urlImagen(900) ? url($producto->urlImagen(900)) : null;

    $payloadPresentaciones = $presentaciones->map(fn ($p) => [
        'id' => $p->id,
        'nombre' => $p->nombre,
        'precio' => (int) $p->precio,
        'precio_formateado' => formato_ars($p->precio),
        'disponible' => (bool) $p->disponible,
    ])->values()->all();
@endphp

<x-layouts.app
    :configuracion="$configuracion"
    :title="$producto->nombre"
    :description="$metaDesc"
    :ogImage="$ogImg"
    ogType="product"
>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        {{-- Breadcrumb --}}
        <nav aria-label="Ruta de navegación" class="mb-6 flex items-center gap-2 text-xs sm:text-sm font-semibold text-sage-600">
            <a href="{{ route('catalogo.index') }}" class="hover:text-terracotta-600 transition">
                ← Volver al catálogo
            </a>
            <span class="text-sage-300">/</span>
            <span class="text-sage-800">{{ $producto->categoria?->nombre }}</span>
        </nav>

        {{-- Ficha principal del producto --}}
        <div
            x-data="{
                presentaciones: @js($payloadPresentaciones),
                presentacionId: {{ $primeraDisponible?->id ?? 'null' }},
                disponibleProducto: {{ $producto->disponible ? 'true' : 'false' }},
                cantidad: 1,
                agregado: false,
                copiado: false,
                get presentacionActual() {
                    return this.presentaciones.find(p => p.id === this.presentacionId) || this.presentaciones[0] || null;
                },
                get maxCantidad() {
                    return this.$store?.cart ? this.$store.cart.maxCantidad : 15;
                },
                get enCarritoActual() {
                    if (!this.$store?.cart || !this.presentacionActual) return 0;
                    return this.$store.cart.cantidadDeItem({{ $producto->id }}, this.presentacionActual.id);
                },
                get restante() {
                    return Math.max(0, this.maxCantidad - this.enCarritoActual);
                },
                get sinCupo() {
                    return this.restante <= 0;
                },
                get puedeAgregar() {
                    return this.disponibleProducto && this.presentacionActual && this.presentacionActual.disponible && !this.sinCupo;
                },
                agregar() {
                    if (!this.puedeAgregar) return;
                    const cantidadAEnviar = Math.min(this.cantidad, this.restante);
                    if (cantidadAEnviar <= 0) return;
                    const item = {
                        producto_id: {{ $producto->id }},
                        presentacion_id: this.presentacionActual.id,
                        nombre_producto: @js($producto->nombre),
                        nombre_presentacion: this.presentacionActual.nombre,
                        precio: this.presentacionActual.precio,
                        cantidad: cantidadAEnviar,
                        imagen: @js($producto->urlImagen(400)),
                        slug: @js($producto->slug),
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
                    setTimeout(() => this.agregado = false, 1500);
                },
                async compartir() {
                    const url = @js(route('catalogo.show', $producto->slug));
                    if (navigator.share) {
                        try {
                            await navigator.share({ title: @js($producto->nombre), url });
                            return;
                        } catch (e) {}
                    }
                    try {
                        await navigator.clipboard.writeText(url);
                        this.copiado = true;
                        setTimeout(() => this.copiado = false, 2000);
                    } catch (e) {}
                }
            }"
            x-effect="if (restante > 0 && cantidad > restante) cantidad = restante"
            class="overflow-hidden rounded-3xl border border-cream-200 bg-cream-50 shadow-soft grid grid-cols-1 md:grid-cols-2"
        >
            {{-- Foto 900px --}}
            <div class="bg-sage-100">
                <x-imagen-producto :producto="$producto" :size="900" :lazy="false" :compacto="false" :configuracion="$configuracion" class="h-full" />
            </div>

            {{-- Detalle y compra --}}
            <div class="flex flex-col min-w-0 p-6 sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-sage-600 bg-sage-100 px-2.5 py-1 rounded-full">
                        {{ $producto->categoria?->nombre }}
                    </span>
                    @if ($producto->categoria?->nota)
                        <span class="text-[11px] font-bold text-terracotta-700 bg-terracotta-100 px-2.5 py-1 rounded-full">
                            {{ $producto->categoria->nota }}
                        </span>
                    @endif
                </div>

                <h1 class="mt-3 font-serif text-3xl font-bold text-sage-900 leading-tight break-words">
                    {{ $producto->nombre }}
                </h1>

                @if (filled($producto->descripcion))
                    <p class="mt-3 text-sm sm:text-base leading-relaxed text-sage-700 break-words [overflow-wrap:anywhere] whitespace-pre-line">
                        {{ $producto->descripcion }}
                    </p>
                @endif

                <div class="mt-6 space-y-3">
                    @if ($presentaciones->count() > 1)
                        <div>
                            <p class="mb-2.5 text-xs font-semibold uppercase tracking-wider text-sage-600">
                                Elegí la presentación
                            </p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($presentaciones as $pres)
                                    <button
                                        type="button"
                                        @if (! $pres->disponible || ! $producto->disponible) disabled @endif
                                        @click="presentacionId = {{ $pres->id }}"
                                        :class="presentacionId === {{ $pres->id }}
                                            ? 'border-sage-500 bg-sage-500 text-white shadow-sm'
                                            : 'border-sage-200 bg-white text-sage-800 hover:border-sage-400'"
                                        class="inline-flex min-h-[44px] items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-45 disabled:line-through"
                                    >
                                        <span>{{ $pres->nombre }}</span>
                                        <span
                                            :class="presentacionId === {{ $pres->id }} ? 'text-honey-200' : 'text-terracotta-600'"
                                            class="font-bold"
                                        >
                                            {{ formato_ars($pres->precio) }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="flex items-baseline gap-2 flex-wrap" x-show="presentacionActual">
                        <span class="font-serif text-3xl font-bold text-terracotta-600" x-text="presentacionActual ? presentacionActual.precio_formateado : ''">
                            {{ $primeraDisponible ? formato_ars($primeraDisponible->precio) : '' }}
                        </span>
                        <span
                            x-show="presentacionActual && presentacionActual.nombre.toLowerCase() !== 'único' && presentacionActual.nombre.toLowerCase() !== 'unico'"
                            class="text-xs sm:text-sm font-semibold text-sage-700"
                            x-text="presentacionActual ? 'x ' + presentacionActual.nombre : ''"
                        ></span>
                    </div>
                </div>

                {{-- Cantidad y Agregar --}}
                <div class="mt-7">
                    @if ($agotado)
                        <button
                            type="button"
                            disabled
                            class="w-full cursor-not-allowed rounded-full bg-sage-100 py-3 text-center text-sm font-semibold text-sage-500"
                        >
                            Agotado temporalmente
                        </button>
                    @else
                        <p x-show="enCarritoActual > 0" x-cloak class="mb-2 text-xs font-semibold text-sage-600">
                            En tu pedido: <span class="text-sage-900 font-bold" x-text="enCarritoActual"></span> / <span x-text="maxCantidad"></span> unidades
                        </p>
                        <div class="flex items-center gap-3">
                            <div class="inline-flex items-center rounded-full border border-sage-200 bg-cream-100" :class="sinCupo ? 'opacity-50' : ''">
                                <button
                                    type="button"
                                    @click="if (cantidad > 1) cantidad--"
                                    :disabled="sinCupo || cantidad <= 1"
                                    class="flex h-11 w-10 items-center justify-center text-base font-bold text-sage-700 hover:text-terracotta-600 rounded-l-full disabled:opacity-35 disabled:cursor-not-allowed"
                                    aria-label="Restar cantidad"
                                >−</button>
                                <span x-text="sinCupo ? 0 : cantidad" class="w-8 text-center text-sm font-bold text-sage-900">1</span>
                                <button
                                    type="button"
                                    @click="if (cantidad < restante) cantidad++"
                                    :disabled="sinCupo || cantidad >= restante"
                                    class="flex h-11 w-10 items-center justify-center text-base font-bold text-sage-700 hover:text-terracotta-600 rounded-r-full disabled:opacity-35 disabled:cursor-not-allowed"
                                    aria-label="Sumar cantidad"
                                >+</button>
                            </div>

                            <button
                                type="button"
                                @click="agregar()"
                                :disabled="!puedeAgregar"
                                :class="sinCupo
                                    ? 'bg-sage-200 text-sage-600'
                                    : (agregado ? 'bg-emerald-700 text-white ring-2 ring-emerald-200' : 'bg-terracotta-500 hover:bg-terracotta-600 text-white')"
                                class="flex-1 h-11 rounded-full px-6 text-sm font-semibold shadow-md transition active:scale-95 disabled:cursor-not-allowed disabled:opacity-75 disabled:active:scale-100"
                            >
                                <span x-show="!sinCupo && !agregado">Agregar al pedido</span>
                                <span x-show="!sinCupo && agregado" x-cloak>✓ Agregado al pedido</span>
                                <span x-show="sinCupo" x-cloak>Máximo alcanzado (<span x-text="maxCantidad"></span>)</span>
                            </button>
                        </div>
                    @endif
                </div>

                <div class="mt-auto pt-6 flex flex-wrap items-center justify-between gap-3 border-t border-sage-100 text-xs text-sage-600">
                    <span>Envíos a domicilio a coordinar por WhatsApp.</span>
                    <button
                        type="button"
                        @click="compartir()"
                        class="font-semibold text-sage-800 hover:text-terracotta-600 underline-offset-2 hover:underline transition"
                    >
                        <span x-show="!copiado">Compartir producto</span>
                        <span x-show="copiado" x-cloak class="text-terracotta-600">✓ Enlace copiado</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Productos relacionados de la misma categoría --}}
        @if ($relacionados->isNotEmpty())
            <section class="mt-12">
                <h2 class="mb-5 font-serif text-2xl font-bold text-sage-900">
                    Más en {{ $producto->categoria?->nombre }}
                </h2>
                <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                    @foreach ($relacionados as $rel)
                        <x-producto-card :producto="$rel" :configuracion="$configuracion" class="w-full" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    @push('modals')
        <x-producto-modal :configuracion="$configuracion" />
    @endpush
</x-layouts.app>
