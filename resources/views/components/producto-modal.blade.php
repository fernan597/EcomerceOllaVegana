@props([
    'configuracion' => null,
])

@php
    $config = $configuracion ?? \App\Models\Configuracion::actual();
@endphp

<div
    x-data="{
        abierto: false,
        producto: null,
        presentacionId: null,
        cantidad: 1,
        agregado: false,
        copiado: false,
        abrir(detalle) {
            this.producto = detalle;
            const primera = (detalle.presentaciones || []).find(p => p.disponible) || (detalle.presentaciones || [])[0] || null;
            this.presentacionId = primera ? primera.id : null;
            this.cantidad = 1;
            this.agregado = false;
            this.copiado = false;
            this.abierto = true;
            document.body.classList.add('overflow-hidden');
        },
        cerrar() {
            this.abierto = false;
            document.body.classList.remove('overflow-hidden');
        },
        get presentacionActual() {
            if (!this.producto || !this.producto.presentaciones) return null;
            return this.producto.presentaciones.find(p => p.id === this.presentacionId) || this.producto.presentaciones[0] || null;
        },
        get disponibleProductoYPres() {
            return Boolean(this.producto && this.producto.disponible && this.presentacionActual && this.presentacionActual.disponible);
        },
        get maxCantidad() {
            return this.$store?.cart ? this.$store.cart.maxCantidad : 15;
        },
        get enCarritoActual() {
            if (!this.$store?.cart || !this.producto || !this.presentacionActual) return 0;
            return this.$store.cart.cantidadDeItem(this.producto.id, this.presentacionActual.id);
        },
        get restante() {
            return Math.max(0, this.maxCantidad - this.enCarritoActual);
        },
        get sinCupo() {
            return this.restante <= 0;
        },
        get puedeAgregar() {
            return this.disponibleProductoYPres && !this.sinCupo;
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
            this.agregado = true;
            setTimeout(() => {
                this.agregado = false;
                this.cerrar();
            }, 850);
        },
        async compartir() {
            if (!this.producto) return;
            if (navigator.share) {
                try {
                    await navigator.share({ title: this.producto.nombre, url: this.producto.url });
                    return;
                } catch (e) {}
            }
            try {
                await navigator.clipboard.writeText(this.producto.url);
                this.copiado = true;
                setTimeout(() => this.copiado = false, 2000);
            } catch (e) {
                window.location.href = this.producto.url;
            }
        }
    }"
    @olla:open-product.window="abrir($event.detail)"
    @keydown.escape.window="if (abierto) cerrar()"
    x-effect="if (restante > 0 && cantidad > restante) cantidad = restante"
    x-show="abierto"
    x-cloak
    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
    role="dialog"
    aria-modal="true"
>
    {{-- Backdrop --}}
    <div
        x-show="abierto"
        x-transition.opacity.duration.200ms
        @click="cerrar()"
        class="fixed inset-0 bg-sage-900/60 backdrop-blur-[2px]"
    ></div>

    {{-- Contenido modal --}}
    <div
        x-show="abierto"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95"
        class="relative z-10 w-full max-w-lg max-h-[92vh] overflow-y-auto overflow-x-hidden rounded-t-3xl sm:rounded-3xl bg-cream-50 shadow-2xl border border-sage-200"
    >
        {{-- Botón cerrar (44px táctil) --}}
        <button
            type="button"
            @click="cerrar()"
            class="absolute top-3 right-3 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-cream-50/95 text-sage-800 hover:bg-white shadow-sm transition"
            aria-label="Cerrar detalle"
        >
            ✕
        </button>

        <template x-if="producto">
            <div>
                {{-- Foto grande 4:3 o placeholder marca --}}
                <div class="relative aspect-[4/3] w-full overflow-hidden bg-sage-100">
                    <template x-if="producto.imagen_900">
                        <img
                            :src="producto.imagen_900"
                            :alt="producto.nombre"
                            class="h-full w-full object-cover"
                        />
                    </template>
                    <template x-if="!producto.imagen_900">
                        <div class="relative flex h-full w-full items-center justify-center bg-gradient-to-br from-cream-100 via-honey-50 to-sage-100">
                            <div class="pointer-events-none absolute inset-0 opacity-30" style="background-image: radial-gradient(rgba(107,142,78,0.2) 1px, transparent 1px); background-size: 20px 20px;"></div>
                            <x-logo :configuracion="$config" size="h-20" />
                        </div>
                    </template>

                    <template x-if="!disponibleProductoYPres">
                        <div class="absolute inset-0 flex items-center justify-center bg-sage-900/45">
                            <span class="rounded-full bg-sage-900/90 px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-cream-100">
                                Agotado
                            </span>
                        </div>
                    </template>
                </div>

                <div class="p-6 min-w-0">
                    {{-- Categoría y nota --}}
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-sage-600 bg-sage-100 px-2.5 py-1 rounded-full" x-text="producto.categoria"></span>
                        <template x-if="producto.categoria_nota">
                            <span class="text-[11px] font-bold text-terracotta-700 bg-terracotta-100 px-2.5 py-1 rounded-full" x-text="producto.categoria_nota"></span>
                        </template>
                    </div>

                    <h2 class="mt-2.5 font-serif text-2xl font-bold text-sage-900 leading-tight break-words" x-text="producto.nombre"></h2>

                    <template x-if="producto.descripcion">
                        <p class="mt-2.5 text-sm leading-relaxed text-sage-700 break-words [overflow-wrap:anywhere] whitespace-pre-line" x-text="producto.descripcion"></p>
                    </template>

                    {{-- Presentaciones y precio con unidad --}}
                    <div class="mt-5 space-y-3">
                        <template x-if="producto.presentaciones.length > 1">
                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-sage-600">
                                    Elegí la presentación
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="pres in producto.presentaciones" :key="pres.id">
                                        <button
                                            type="button"
                                            :disabled="!pres.disponible || !producto.disponible"
                                            @click="presentacionId = pres.id"
                                            :class="presentacionId === pres.id
                                                ? 'border-sage-500 bg-sage-500 text-white shadow-sm'
                                                : 'border-sage-200 bg-white text-sage-800 hover:border-sage-400'"
                                            class="inline-flex min-h-[44px] items-center gap-2 rounded-full border px-4 py-2 text-xs sm:text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-45 disabled:line-through"
                                        >
                                            <span x-text="pres.nombre"></span>
                                            <span
                                                :class="presentacionId === pres.id ? 'text-honey-200' : 'text-terracotta-600'"
                                                class="font-bold"
                                                x-text="pres.precio_formateado"
                                            ></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="presentacionActual">
                            <div class="flex items-baseline gap-2 flex-wrap">
                                <span class="font-serif text-2xl font-bold text-terracotta-600" x-text="presentacionActual.precio_formateado"></span>
                                <template x-if="presentacionActual.nombre.toLowerCase() !== 'único' && presentacionActual.nombre.toLowerCase() !== 'unico'">
                                    <span class="text-xs font-semibold text-sage-700" x-text="'x ' + presentacionActual.nombre"></span>
                                </template>
                            </div>
                        </template>
                    </div>

                    {{-- Cantidad y Agregar --}}
                    <div class="mt-6 space-y-2">
                        <p x-show="enCarritoActual > 0" x-cloak class="text-xs font-semibold text-sage-600">
                            En tu pedido: <span class="text-sage-900 font-bold" x-text="enCarritoActual"></span> / <span x-text="maxCantidad"></span> unidades
                        </p>
                        <div class="flex items-center gap-3">
                            <div class="inline-flex items-center rounded-full border border-sage-200 bg-white" :class="!puedeAgregar ? 'opacity-50' : ''">
                                <button
                                    type="button"
                                    @click="if (cantidad > 1) cantidad--"
                                    :disabled="!puedeAgregar || cantidad <= 1"
                                    class="flex h-11 w-10 items-center justify-center text-base font-bold text-sage-700 hover:text-terracotta-600 rounded-l-full disabled:opacity-40 disabled:cursor-not-allowed"
                                    aria-label="Restar cantidad"
                                >−</button>
                                <span x-text="sinCupo ? 0 : cantidad" class="w-8 text-center text-sm font-bold text-sage-900"></span>
                                <button
                                    type="button"
                                    @click="if (cantidad < restante) cantidad++"
                                    :disabled="!puedeAgregar || cantidad >= restante"
                                    class="flex h-11 w-10 items-center justify-center text-base font-bold text-sage-700 hover:text-terracotta-600 rounded-r-full disabled:opacity-40 disabled:cursor-not-allowed"
                                    aria-label="Sumar cantidad"
                                >+</button>
                            </div>

                            <button
                                type="button"
                                @click="agregar()"
                                :disabled="!puedeAgregar"
                                :class="agregado ? 'bg-emerald-700 text-white ring-2 ring-emerald-200' : 'bg-terracotta-500 hover:bg-terracotta-600 text-white'"
                                class="flex-1 h-11 rounded-full px-5 text-sm font-semibold shadow-md transition active:scale-95 disabled:cursor-not-allowed disabled:bg-sage-200 disabled:text-sage-600 disabled:active:scale-100"
                            >
                                <span x-show="!disponibleProductoYPres">Agotado</span>
                                <span x-show="disponibleProductoYPres && sinCupo" x-cloak>Máximo alcanzado (<span x-text="maxCantidad"></span>)</span>
                                <span x-show="puedeAgregar && !agregado">Agregar al pedido</span>
                                <span x-show="agregado" x-cloak>✓ Agregado al pedido</span>
                            </button>
                        </div>
                    </div>

                    {{-- Compartir / Link directo --}}
                    <div class="mt-5 pt-4 border-t border-sage-200/70 flex items-center justify-between gap-3 text-xs">
                        <button
                            type="button"
                            @click="compartir()"
                            class="font-semibold text-sage-700 hover:text-terracotta-600 underline-offset-2 hover:underline transition"
                        >
                            <span x-show="!copiado">Compartir enlace de este producto</span>
                            <span x-show="copiado" x-cloak class="text-terracotta-600">✓ Enlace copiado</span>
                        </button>
                        <a
                            :href="producto.url"
                            class="font-medium text-sage-500 hover:text-sage-800 transition"
                        >
                            Abrir página →
                        </a>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
