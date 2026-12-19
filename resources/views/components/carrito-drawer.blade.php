@props([
    'configuracion' => null,
])

@php
    $config = $configuracion ?? \App\Models\Configuracion::actual();
    $checkoutUrl = \Illuminate\Support\Facades\Route::has('checkout.index')
        ? route('checkout.index')
        : '#checkout-pendiente';
@endphp

<div x-data @keydown.escape.window="if ($store.cart.abierto) $store.cart.cerrarDrawer()">
    {{-- Drawer lateral del carrito --}}
    <div
        x-show="$store.cart.abierto"
        x-cloak
        class="fixed inset-0 z-50 overflow-hidden"
        role="dialog"
        aria-modal="true"
        aria-label="Tu pedido"
    >
        {{-- Backdrop --}}
        <div
            x-show="$store.cart.abierto"
            x-transition.opacity.duration.200ms
            @click="$store.cart.cerrarDrawer()"
            class="fixed inset-0 bg-sage-900/50 backdrop-blur-[2px]"
        ></div>

        {{-- Panel derecho --}}
        <div class="fixed inset-y-0 right-0 flex max-w-full pl-8 sm:pl-12">
            <aside
                x-show="$store.cart.abierto"
                x-transition:enter="transform transition ease-out duration-250"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transform transition ease-in duration-200"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="flex h-full w-screen max-w-md flex-col bg-cream-50 shadow-2xl border-l border-sage-200"
            >
                {{-- Cabecera --}}
                <div class="flex items-center justify-between bg-cream-50 px-5 py-4 border-b border-cream-200">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-sage-100 text-sage-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-serif text-xl font-bold text-sage-900 leading-none">Tu Pedido</h2>
                            <p class="mt-0.5 text-xs text-sage-600">
                                <span x-text="$store.cart.totalUnidades">0</span>
                                <span x-text="$store.cart.totalUnidades === 1 ? 'unidad' : 'unidades'"></span>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1" x-data="{ confirmando: false, timer: null }">
                        <button
                            type="button"
                            x-show="$store.cart.items.length > 0 && !confirmando"
                            @click="confirmando = true; clearTimeout(timer); timer = setTimeout(() => confirmando = false, 3500)"
                            class="inline-flex min-h-[44px] items-center rounded-full px-3 text-xs font-semibold text-sage-600 hover:bg-terracotta-50 hover:text-terracotta-600 transition"
                        >
                            Vaciar
                        </button>
                        <button
                            type="button"
                            x-show="$store.cart.items.length > 0 && confirmando"
                            x-cloak
                            @click="$store.cart.vaciar(); confirmando = false; clearTimeout(timer)"
                            class="inline-flex min-h-[44px] items-center rounded-full bg-terracotta-500 px-3.5 text-xs font-bold text-white shadow-xs hover:bg-terracotta-600 transition"
                        >
                            ¿Vaciar todo?
                        </button>
                        <button
                            type="button"
                            @click="confirmando = false; $store.cart.cerrarDrawer()"
                            aria-label="Cerrar pedido"
                            class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-sage-600 hover:bg-sage-100 hover:text-sage-900 transition"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Aviso de pedido mínimo (solo si está configurado en el panel) --}}
                <template x-if="$store.cart.tieneMinimo">
                    <div class="bg-sage-50 px-5 py-3 border-b border-sage-200/70">
                        <p class="text-xs font-medium text-sage-700 mb-1.5">
                            <template x-if="$store.cart.cumpleMinimo">
                                <span class="font-bold text-sage-800">✓ Alcanzaste el pedido mínimo (<span x-text="$store.cart.formato($store.cart.pedidoMinimo)"></span>)</span>
                            </template>
                            <template x-if="!$store.cart.cumpleMinimo">
                                <span>
                                    Te faltan <strong class="text-terracotta-600" x-text="$store.cart.formato($store.cart.faltaParaMinimo)"></strong> para el pedido mínimo de <strong x-text="$store.cart.formato($store.cart.pedidoMinimo)"></strong>
                                </span>
                            </template>
                        </p>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-sage-200">
                            <div
                                class="h-full rounded-full transition-all duration-300"
                                :class="$store.cart.cumpleMinimo ? 'bg-sage-500' : 'bg-terracotta-500'"
                                :style="`width: ${$store.cart.porcentajeMinimo}%`"
                            ></div>
                        </div>
                    </div>
                </template>

                {{-- Lista de ítems --}}
                <div class="flex-1 overflow-y-auto px-5 py-4 space-y-3">
                    {{-- Estado vacío --}}
                    <template x-if="$store.cart.items.length === 0">
                        <div class="flex h-full flex-col items-center justify-center py-12 text-center">
                            <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-sage-100 text-sage-500">
                                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z" />
                                </svg>
                            </div>
                            <p class="font-serif text-lg font-bold text-sage-900">Tu pedido está vacío</p>
                            <p class="mt-1 max-w-[240px] text-xs text-sage-600 leading-relaxed">
                                Elegí tus productos y presentaciones del catálogo para armar tu pedido y enviarlo por WhatsApp.
                            </p>
                            <button
                                type="button"
                                @click="$store.cart.cerrarDrawer()"
                                class="mt-5 inline-flex min-h-[44px] items-center rounded-full bg-terracotta-500 hover:bg-terracotta-600 px-6 text-sm font-semibold text-white shadow-sm transition"
                            >
                                Explorar catálogo
                            </button>
                        </div>
                    </template>

                    {{-- Ítems cargados (producto + presentación en líneas separadas) --}}
                    <template x-for="item in $store.cart.items" :key="item.key">
                        <div class="flex gap-3 rounded-2xl border border-sage-200/70 bg-white p-3 shadow-xs">
                            {{-- Miniatura o emblema --}}
                            <div class="h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-sage-100">
                                <template x-if="item.imagen">
                                    <img :src="item.imagen" :alt="item.nombre_producto" class="h-full w-full object-cover" />
                                </template>
                                <template x-if="!item.imagen">
                                    <div class="flex h-full w-full items-center justify-center bg-sage-600 p-2">
                                        <x-logo :configuracion="$config" size="w-10 h-10" />
                                    </div>
                                </template>
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h4 class="font-serif text-sm font-bold text-sage-900 leading-snug line-clamp-2" x-text="item.nombre_producto"></h4>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <span class="rounded-full bg-sage-100 px-2 py-0.5 text-[11px] font-semibold text-sage-700" x-text="item.nombre_presentacion"></span>
                                            <span class="text-[11px] text-sage-500" x-text="$store.cart.formato(item.precio) + ' c/u'"></span>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        @click="$store.cart.quitar(item.key)"
                                        class="shrink-0 -mr-1 -mt-1 inline-flex h-9 w-9 items-center justify-center rounded-xl text-sage-500 hover:bg-terracotta-50 hover:text-terracotta-600 transition"
                                        aria-label="Quitar producto"
                                    >
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>

                                <div class="mt-2.5 flex items-center justify-between gap-2">
                                    <span class="font-serif text-base font-bold text-terracotta-600" x-text="$store.cart.formato(item.precio * item.cantidad)"></span>

                                    <div class="flex items-center gap-2">
                                        <span
                                            x-show="item.cantidad >= $store.cart.maxCantidad"
                                            x-cloak
                                            class="text-[10px] font-semibold text-terracotta-600"
                                        >
                                            Máx. <span x-text="$store.cart.maxCantidad"></span>
                                        </span>
                                        <div class="inline-flex items-center rounded-full border border-sage-200 bg-cream-100">
                                            <button
                                                type="button"
                                                @click="$store.cart.decrementar(item.key)"
                                                class="flex h-9 w-9 items-center justify-center rounded-l-full text-base font-bold text-sage-700 hover:text-terracotta-600 active:bg-cream-200 transition"
                                                aria-label="Restar unidad"
                                            >−</button>
                                            <span class="min-w-[24px] text-center text-sm font-bold text-sage-900 select-none" x-text="item.cantidad"></span>
                                            <button
                                                type="button"
                                                @click="$store.cart.incrementar(item.key)"
                                                :disabled="item.cantidad >= $store.cart.maxCantidad"
                                                class="flex h-9 w-9 items-center justify-center rounded-r-full text-base font-bold text-sage-700 hover:text-terracotta-600 active:bg-cream-200 transition disabled:opacity-35 disabled:cursor-not-allowed"
                                                aria-label="Sumar unidad"
                                            >+</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Resumen y botón continuar --}}
                <div class="border-t border-cream-200 bg-cream-50 p-5 space-y-3.5">
                    <div class="space-y-1">
                        <div class="flex items-baseline justify-between">
                            <span class="text-sm font-semibold text-sage-700">Total productos</span>
                            <span class="font-serif text-2xl font-bold text-sage-900" x-text="$store.cart.subtotalFormateado">$0</span>
                        </div>
                        <p class="text-[11px] text-sage-600">
                            Envío a coordinar por WhatsApp (no incluido en el total).
                        </p>
                    </div>

                    <template x-if="$store.cart.puedeContinuar">
                        <a
                            href="{{ $checkoutUrl }}"
                            class="flex min-h-[48px] w-full items-center justify-center gap-2 rounded-full bg-terracotta-500 hover:bg-terracotta-600 py-3.5 text-sm font-semibold text-white shadow-md transition active:scale-95"
                        >
                            <span>Continuar al pedido</span>
                            <span aria-hidden="true">→</span>
                        </a>
                    </template>

                    <template x-if="!$store.cart.puedeContinuar">
                        <button
                            type="button"
                            disabled
                            class="flex min-h-[48px] w-full cursor-not-allowed items-center justify-center rounded-full bg-sage-200 py-3.5 text-sm font-semibold text-sage-600"
                        >
                            <span x-show="$store.cart.items.length === 0">Agregá productos para continuar</span>
                            <span x-show="$store.cart.items.length > 0 && !$store.cart.cumpleMinimo" x-cloak>
                                Alcanzá el mínimo de <span x-text="$store.cart.formato($store.cart.pedidoMinimo)"></span>
                            </span>
                        </button>
                    </template>
                </div>
            </aside>
        </div>
    </div>

    {{-- Barra flotante inferior en mobile cuando hay productos en el carrito --}}
    @unless (request()->routeIs('checkout.*') || request()->routeIs('pedidos.*'))
        <div
            x-show="$store.cart.totalUnidades > 0 && !$store.cart.abierto"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-4"
            class="fixed inset-x-0 bottom-4 z-40 px-4 sm:hidden pointer-events-none"
        >
            <button
                type="button"
                @click="$store.cart.abrirDrawer()"
                class="pointer-events-auto mx-auto flex min-h-[48px] w-full max-w-md items-center justify-between rounded-full bg-sage-800 px-5 py-3 text-cream-50 shadow-xl ring-1 ring-honey-200/25 active:scale-[0.98] transition"
            >
                <span class="inline-flex items-center gap-2.5 text-sm font-semibold">
                    <span class="inline-flex h-6 min-w-[24px] items-center justify-center rounded-full bg-honey-200 px-1.5 text-xs font-bold text-sage-900" x-text="$store.cart.totalUnidades">0</span>
                    <span>Ver mi pedido</span>
                </span>
                <span class="font-serif text-base font-bold text-honey-200" x-text="$store.cart.subtotalFormateado">$0</span>
            </button>
        </div>
    @endunless

    {{-- Toast liviano de confirmación al agregar --}}
    <div
        x-show="$store.cart.toastVisible"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-3"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-3"
        class="fixed bottom-20 sm:bottom-6 left-1/2 -translate-x-1/2 z-50 w-[90%] max-w-sm pointer-events-none"
    >
        <div class="flex items-center gap-2.5 rounded-2xl border border-sage-700 bg-sage-900 px-4 py-3 text-xs sm:text-sm font-medium text-cream-50 shadow-xl">
            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-sage-500 text-white text-xs font-bold">✓</span>
            <span class="truncate" x-text="$store.cart.toastMensaje"></span>
        </div>
    </div>
</div>
