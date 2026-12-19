<x-layouts.app
    :configuracion="$configuracion"
    title="Pedido #{{ $pedido->codigo }} enviado"
    description="Confirmación de pedido #{{ $pedido->codigo }} en {{ $configuracion->nombre_negocio }}."
>
    <div
        x-data="{
            copiado: false,
            init() {
                @if ($esPropiaSesion)
                    if (this.$store.cart) {
                        this.$store.cart.vaciar();
                    }
                    @if ($abrirAuto && $whatsappUrl)
                        setTimeout(() => {
                            window.open(@js($whatsappUrl), '_blank', 'noopener');
                        }, 550);
                    @endif
                @endif
            },
            async copiarMensaje() {
                try {
                    await navigator.clipboard.writeText(@js($mensajeTexto ?? ''));
                    this.copiado = true;
                    setTimeout(() => this.copiado = false, 2500);
                } catch (e) {}
            }
        }"
        class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14"
    >
        <div class="rounded-3xl border border-cream-200 bg-cream-50 p-6 sm:p-10 shadow-soft text-center space-y-6">
            {{-- Ícono de confirmación --}}
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-sage-100 text-sage-600">
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
            </div>

            <div>
                <span class="inline-flex items-center rounded-full bg-sage-100 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-sage-700">
                    Pedido #{{ $pedido->codigo }}
                </span>
                <h1 class="mt-3 font-serif text-3xl sm:text-4xl font-bold text-sage-900">
                    ¡Pedido registrado!
                </h1>
                <p class="mt-2 text-sm sm:text-base text-sage-600">
                    @if ($esPropiaSesion)
                        Enviá el mensaje por WhatsApp para coordinar el horario de entrega o retiro con Ceci.
                    @else
                        Estado actual del pedido: <strong class="text-sage-900">{{ $pedido->etiqueta_estado }}</strong>.
                    @endif
                </p>
            </div>

            {{-- Botón principal de WhatsApp (solo en la sesión que creó el pedido) --}}
            @if ($esPropiaSesion && $whatsappUrl)
                <div class="space-y-3 pt-1">
                    <a
                        href="{{ $whatsappUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[48px] w-full sm:w-auto items-center justify-center gap-2.5 rounded-full bg-[#128C7E] hover:bg-[#0F7569] px-7 py-3.5 text-sm sm:text-base font-bold text-white shadow-md transition active:scale-95"
                    >
                        <svg class="h-5 w-5 fill-current shrink-0" viewBox="0 0 32 32" aria-hidden="true">
                            <path d="M16.002 3.2c-7.06 0-12.8 5.74-12.8 12.8 0 2.26.59 4.47 1.71 6.41L3.1 28.9l6.66-1.75a12.74 12.74 0 0 0 6.24 1.63h.01c7.06 0 12.8-5.74 12.8-12.8 0-3.42-1.33-6.63-3.75-9.05A12.72 12.72 0 0 0 16.002 3.2Zm0 23.43h-.01a10.6 10.6 0 0 1-5.41-1.48l-.39-.23-3.95 1.04 1.06-3.85-.25-.4a10.6 10.6 0 0 1-1.63-5.65c0-5.87 4.78-10.64 10.65-10.64 2.84 0 5.52 1.11 7.53 3.12a10.57 10.57 0 0 1 3.11 7.53c0 5.87-4.78 10.66-10.71 10.66Zm5.84-7.97c-.32-.16-1.89-.93-2.19-1.04-.29-.11-.51-.16-.72.16-.21.32-.83 1.04-1.01 1.25-.19.21-.37.24-.69.08-.32-.16-1.35-.5-2.57-1.59-.95-.85-1.59-1.9-1.78-2.22-.19-.32-.02-.49.14-.65.14-.14.32-.37.48-.56.16-.19.21-.32.32-.53.11-.21.05-.4-.03-.56-.08-.16-.72-1.74-.99-2.38-.26-.63-.53-.54-.72-.55h-.61c-.21 0-.56.08-.85.4-.29.32-1.12 1.09-1.12 2.67 0 1.57 1.15 3.09 1.31 3.31.16.21 2.26 3.45 5.47 4.84.76.33 1.36.53 1.82.67.77.24 1.46.21 2.01.13.61-.09 1.89-.77 2.16-1.52.27-.75.27-1.39.19-1.52-.08-.13-.29-.21-.61-.37Z"/>
                        </svg>
                        <span>Abrir pedido en WhatsApp</span>
                    </a>
                    <p class="text-xs text-sage-600">
                        Si WhatsApp no se abrió automáticamente, tocá el botón de arriba.
                    </p>
                </div>
            @endif

            {{-- Detalle del pedido (resumen seguro) --}}
            <div class="rounded-2xl border border-sage-200/70 bg-cream-50 p-5 text-left space-y-4">
                <div class="flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-sage-500">
                    <span>Detalle del pedido</span>
                    <span>{{ $pedido->created_at?->format('d/m/Y H:i') }}</span>
                </div>

                <ul class="divide-y divide-sage-200/70 text-sm">
                    @foreach ($pedido->items as $item)
                        <li class="py-2.5 flex items-start justify-between gap-3">
                            <div>
                                <span class="font-bold text-terracotta-600">{{ $item->cantidad }}x</span>
                                <span class="font-semibold text-sage-900">{{ $item->nombre_producto_snapshot }}</span>
                                <span class="text-xs text-sage-600">({{ $item->nombre_presentacion_snapshot }})</span>
                            </div>
                            <span class="shrink-0 font-serif font-bold text-sage-900">
                                {{ formato_ars($item->subtotal) }}
                            </span>
                        </li>
                    @endforeach
                </ul>

                <div class="border-t border-sage-200 pt-3 flex items-baseline justify-between">
                    <span class="text-sm font-semibold text-sage-700">Total productos</span>
                    <span class="font-serif text-2xl font-bold text-terracotta-600">
                        {{ formato_ars($pedido->total) }}
                    </span>
                </div>

                @if ($esPropiaSesion)
                    <div class="border-t border-sage-200/70 pt-3 space-y-1 text-xs text-sage-700">
                        <p>
                            <strong>Entrega:</strong>
                            @if ($pedido->tipo_entrega === \App\Models\Pedido::ENTREGA_RETIRO)
                                Retiro
                            @else
                                Envío a coordinar{{ filled($pedido->direccion) ? ' – ' . $pedido->direccion : '' }}
                            @endif
                        </p>
                        @if ($pedido->fecha_entrega_estimada)
                            <p><strong>Fecha estimada:</strong> {{ $pedido->fecha_entrega_estimada->format('d/m/Y') }}</p>
                        @endif
                        <p><strong>Nombre:</strong> {{ $pedido->nombre_cliente }}</p>
                        @if (filled($pedido->notas))
                            <p><strong>Notas:</strong> {{ $pedido->notas }}</p>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Acciones secundarias --}}
            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                @if ($esPropiaSesion && $mensajeTexto)
                    <button
                        type="button"
                        @click="copiarMensaje()"
                        class="inline-flex min-h-[44px] items-center rounded-full border border-sage-300 bg-white hover:bg-sage-50 px-5 py-2.5 text-xs sm:text-sm font-semibold text-sage-800 transition"
                    >
                        <span x-show="!copiado">Copiar mensaje de WhatsApp</span>
                        <span x-show="copiado" x-cloak class="text-terracotta-600">✓ Mensaje copiado</span>
                    </button>
                @endif

                <a
                    href="{{ route('catalogo.index') }}"
                    class="inline-flex min-h-[44px] items-center rounded-full bg-cream-100 hover:bg-cream-200 px-5 py-2.5 text-xs sm:text-sm font-semibold text-sage-800 transition"
                >
                    Volver al catálogo
                </a>
            </div>
        </div>
    </div>
</x-layouts.app>
