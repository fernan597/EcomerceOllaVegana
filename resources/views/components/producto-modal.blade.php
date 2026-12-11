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
        get puedeAgregar() {
            return Boolean(this.producto && this.producto.disponible && this.presentacionActual && this.presentacionActual.disponible);
        },
        agregar() {
            if (!this.puedeAgregar) return;
            const item = {
                producto_id: this.producto.id,
                presentacion_id: this.presentacionActual.id,
                nombre_producto: this.producto.nombre,
                nombre_presentacion: this.presentacionActual.nombre,
                precio: this.presentacionActual.precio,
                cantidad: this.cantidad,
                imagen: this.producto.imagen_400,
                slug: this.producto.slug,
            };
            if (window.Alpine && Alpine.store('cart')) {
                Alpine.store('cart').agregar(item);
            } else {
                this.$dispatch('olla:add-to-cart', item);
            }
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
        class="relative z-10 w-full max-w-lg max-h-[92vh] overflow-y-auto rounded-t-3xl sm:rounded-3xl bg-cream-50 shadow-2xl border border-sage-200"
    >
        {{-- Botón cerrar --}}
        <button
            type="button"
            @click="cerrar()"
            class="absolute top-3.5 right-3.5 z-20 flex h-9 w-9 items-center justify-center rounded-full bg-white/90 text-sage-800 hover:bg-white shadow-sm transition"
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
                        <div class="relative flex h-full w-full flex-col items-center justify-center p-6 text-center bg-gradient-to-br from-cream-100 via-honey-50 to-sage-100">
                            <div class="pointer-events-none absolute inset-0 opacity-30" style="background-image: radial-gradient(rgba(107,142,78,0.2) 1px, transparent 1px); background-size: 20px 20px;"></div>
                            <x-logo :configuracion="$config" size="w-14 h-14 mb-3 ring-2 ring-sage-200" />
                            <p class="relative z-10 font-serif text-2xl font-bold text-sage-900" x-text="producto.nombre"></p>
                        </div>
                    </template>

                    <template x-if="!puedeAgregar">
                        <div class="absolute inset-0 flex items-center justify-center bg-sage-900/45">
                            <span class="rounded-full bg-sage-900/90 px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-cream-100">
                                Agotado
                            </span>
                        </div>
                    </template>
                </div>

                <div class="p-6">
                    {{-- Categoría y nota --}}
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-sage-600 bg-sage-100 px-2.5 py-1 rounded-full" x-text="producto.categoria"></span>
                        <template x-if="producto.categoria_nota">
                            <span class="text-[11px] font-bold text-terracotta-700 bg-terracotta-100 px-2.5 py-1 rounded-full" x-text="producto.categoria_nota"></span>
                        </template>
                    </div>

                    <h2 class="mt-2.5 font-serif text-2xl font-bold text-sage-900 leading-tight" x-text="producto.nombre"></h2>

                    <template x-if="producto.descripcion">
                        <p class="mt-2.5 text-sm leading-relaxed text-sage-700" x-text="producto.descripcion"></p>
                    </template>

                    {{-- Presentaciones --}}
                    <div class="mt-5">
                        <template x-if="producto.presentaciones.length > 1">
                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-sage-500">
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
                                            class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs sm:text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-45 disabled:line-through"
                                        >
                                            <span x-text="pres.nombre"></span>
                                            <span
                                                :class="presentacionId === pres.id ? 'text-cream-300' : 'text-terracotta-600'"
                                                class="font-bold"
                                                x-text="pres.precio_formateado"
                                            ></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="producto.presentaciones.length === 1 && presentacionActual">
                            <div class="flex items-baseline gap-2.5">
                                <span class="font-serif text-2xl font-bold text-terracotta-600" x-text="presentacionActual.precio_formateado"></span>
                                <template x-if="presentacionActual.nombre.toLowerCase() !== 'único' && presentacionActual.nombre.toLowerCase() !== 'unico'">
                                    <span class="rounded-full bg-sage-100 px-2.5 py-0.5 text-xs font-semibold text-sage-700" x-text="presentacionActual.nombre"></span>
                                </template>
                            </div>
                        </template>
                    </div>

                    {{-- Cantidad y Agregar --}}
                    <div class="mt-6 flex items-center gap-3">
                        <div class="inline-flex items-center rounded-full border border-sage-200 bg-white">
                            <button
                                type="button"
                                @click="if (cantidad > 1) cantidad--"
                                :disabled="!puedeAgregar"
                                class="flex h-11 w-10 items-center justify-center text-base font-bold text-sage-700 hover:text-terracotta-600 rounded-l-full disabled:opacity-40"
                                aria-label="Restar cantidad"
                            >−</button>
                            <span x-text="cantidad" class="w-8 text-center text-sm font-bold text-sage-900"></span>
                            <button
                                type="button"
                                @click="if (cantidad < 99) cantidad++"
                                :disabled="!puedeAgregar"
                                class="flex h-11 w-10 items-center justify-center text-base font-bold text-sage-700 hover:text-terracotta-600 rounded-r-full disabled:opacity-40"
                                aria-label="Sumar cantidad"
                            >+</button>
                        </div>

                        <button
                            type="button"
                            @click="agregar()"
                            :disabled="!puedeAgregar"
                            :class="agregado ? 'bg-terracotta-500 text-white' : 'bg-sage-500 hover:bg-sage-600 text-white'"
                            class="flex-1 h-11 rounded-full px-5 text-sm font-semibold shadow-md transition active:scale-95 disabled:cursor-not-allowed disabled:bg-sage-200 disabled:text-sage-500"
                        >
                            <span x-show="!puedeAgregar">Agotado</span>
                            <span x-show="puedeAgregar && !agregado">Agregar al pedido</span>
                            <span x-show="agregado" x-cloak>✓ Agregado al pedido</span>
                        </button>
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
