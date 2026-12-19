@php
    $whatsappHref = whatsapp_url($configuracion->whatsappEfectivo(), 'Hola! Tengo una consulta sobre cómo comprar en ' . $configuracion->nombre_negocio);
    $instagramHref = $configuracion->instagramUrl();
@endphp

<x-layouts.app
    :configuracion="$configuracion"
    title="Cómo comprar, envíos y horarios"
    description="Información sobre cómo hacer tu pedido por WhatsApp, horarios de atención y envíos a coordinar en {{ $configuracion->nombre_negocio }}."
>
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <a
            href="{{ route('catalogo.index') }}"
            class="inline-flex items-center gap-1.5 text-sm font-semibold text-sage-600 hover:text-terracotta-600 transition"
        >
            ← Volver al catálogo
        </a>

        <div class="mt-5 rounded-3xl border border-cream-200 bg-cream-50 p-6 sm:p-8 shadow-soft space-y-6">
            <div>
                <span class="inline-block font-sans text-xs font-bold uppercase tracking-wider text-terracotta-600">Información útil</span>
                <h1 class="font-serif text-3xl sm:text-4xl font-bold text-sage-900 mt-0.5">
                    Cómo comprar, envíos y horarios
                </h1>
                <p class="mt-2 text-sm sm:text-base text-sage-700">
                    Todo lo que necesitás saber para armar tu pedido en {{ $configuracion->nombre_negocio }}.
                </p>
            </div>

            @if (filled($configuracion->texto_como_comprar))
                <section class="rounded-2xl bg-cream-100 p-5 border border-sage-200/60">
                    <h2 class="font-serif text-xl font-bold text-sage-900">Paso a paso</h2>
                    <div class="mt-2 whitespace-pre-line text-sm sm:text-base leading-relaxed text-sage-700">
                        {{ $configuracion->texto_como_comprar }}
                    </div>
                </section>
            @endif

            <div id="envios-horarios" class="grid grid-cols-1 gap-4 sm:grid-cols-2 scroll-mt-28">
                <section class="rounded-2xl bg-cream-50 p-5 border border-sage-200/70">
                    <h2 class="font-serif text-xl font-bold text-sage-900">Envíos y retiros</h2>
                    <div class="mt-2 whitespace-pre-line text-sm leading-relaxed text-sage-700">
                        {{ $configuracion->texto_zona_envio ?: 'Envíos a domicilio a coordinar por WhatsApp. El costo del envío no está incluido en el total del pedido.' }}
                    </div>
                </section>

                <section class="rounded-2xl bg-cream-50 p-5 border border-sage-200/70">
                    <h2 class="font-serif text-xl font-bold text-sage-900">Horarios</h2>
                    <div class="mt-2 whitespace-pre-line text-sm leading-relaxed text-sage-700">
                        {{ $configuracion->horarios ?: 'Consultanos nuestros horarios disponibles por WhatsApp.' }}
                    </div>
                </section>
            </div>

            @if ($configuracion->pedido_minimo)
                <div class="rounded-2xl border border-terracotta-400/40 bg-terracotta-50 px-5 py-3.5 text-sm font-semibold text-sage-900">
                    Pedido mínimo actual: <span class="text-terracotta-600 font-bold">{{ formato_ars($configuracion->pedido_minimo) }}</span> (sin contar el envío).
                </div>
            @endif

            {{-- Preguntas frecuentes (acordeón) --}}
            <section id="preguntas-frecuentes" class="pt-2 scroll-mt-28" x-data="{ abierta: 0 }">
                <h2 class="font-serif text-2xl font-bold text-sage-900 mb-4">Preguntas frecuentes</h2>
                <div class="space-y-2.5">
                    @php
                        $faqs = [
                            [
                                'q' => '¿El precio del catálogo incluye el envío?',
                                'a' => 'No. Los precios corresponden solo a los productos. El envío a domicilio se coordina directamente por WhatsApp según tu zona, o podés elegir retiro sin cargo.',
                            ],
                            [
                                'q' => '¿Cómo se conservan y cocinan los productos?',
                                'a' => 'Todos nuestros productos son congelados artesanales 100% veganos. Conservalos en el freezer y cocinalos directamente al horno, sartén o airfryer sin necesidad de descongelar.',
                            ],
                            [
                                'q' => '¿Cómo y cuándo se paga el pedido?',
                                'a' => 'No pedimos pagos online en la web. Al confirmar tu pedido se abre WhatsApp con el detalle listo para coordinar el horario de entrega/retiro y el medio de pago con Ceci.',
                            ],
                            [
                                'q' => '¿Con cuánta anticipación conviene hacer el pedido?',
                                'a' => 'Podés enviar tu pedido en cualquier momento desde la web y te confirmamos disponibilidad para el día o la próxima fecha de entrega.',
                            ],
                            [
                                'q' => '¿Todos los productos son 100% veganos?',
                                'a' => 'Sí, todos los productos de La Olla Vegana son 100% de origen vegetal, elaborados de manera casera y artesanal.',
                            ],
                        ];
                    @endphp

                    @foreach ($faqs as $idx => $faq)
                        <div class="rounded-2xl border border-sage-200/70 bg-cream-50 overflow-hidden">
                            <button
                                type="button"
                                @click="abierta = abierta === {{ $idx }} ? -1 : {{ $idx }}"
                                :aria-expanded="(abierta === {{ $idx }}).toString()"
                                class="w-full min-h-[48px] flex items-center justify-between gap-3 px-4 py-3.5 text-left text-sm font-bold text-sage-900 hover:bg-sage-50/70 transition"
                            >
                                <span>{{ $faq['q'] }}</span>
                                <span
                                    class="shrink-0 text-terracotta-500 font-bold transition-transform duration-200"
                                    :class="abierta === {{ $idx }} ? 'rotate-45' : ''"
                                >+</span>
                            </button>
                            <div
                                x-show="abierta === {{ $idx }}"
                                x-cloak
                                class="px-4 pb-4 text-xs sm:text-sm leading-relaxed text-sage-700"
                            >
                                {{ $faq['a'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <a
                    href="{{ route('catalogo.index') }}"
                    class="inline-flex min-h-[44px] items-center rounded-full bg-terracotta-500 hover:bg-terracotta-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition"
                >
                    Ir al catálogo
                </a>

                @if ($configuracion->whatsappEfectivo() !== '')
                    <a
                        href="{{ $whatsappHref }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-[#128C7E] hover:bg-[#0F7569] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition"
                    >
                        <svg class="h-4 w-4 fill-current shrink-0" viewBox="0 0 32 32" aria-hidden="true">
                            <path d="M16.002 3.2c-7.06 0-12.8 5.74-12.8 12.8 0 2.26.59 4.47 1.71 6.41L3.1 28.9l6.66-1.75a12.74 12.74 0 0 0 6.24 1.63h.01c7.06 0 12.8-5.74 12.8-12.8 0-3.42-1.33-6.63-3.75-9.05A12.72 12.72 0 0 0 16.002 3.2Zm0 23.43h-.01a10.6 10.6 0 0 1-5.41-1.48l-.39-.23-3.95 1.04 1.06-3.85-.25-.4a10.6 10.6 0 0 1-1.63-5.65c0-5.87 4.78-10.64 10.65-10.64 2.84 0 5.52 1.11 7.53 3.12a10.57 10.57 0 0 1 3.11 7.53c0 5.87-4.78 10.66-10.71 10.66Zm5.84-7.97c-.32-.16-1.89-.93-2.19-1.04-.29-.11-.51-.16-.72.16-.21.32-.83 1.04-1.01 1.25-.19.21-.37.24-.69.08-.32-.16-1.35-.5-2.57-1.59-.95-.85-1.59-1.9-1.78-2.22-.19-.32-.02-.49.14-.65.14-.14.32-.37.48-.56.16-.19.21-.32.32-.53.11-.21.05-.4-.03-.56-.08-.16-.72-1.74-.99-2.38-.26-.63-.53-.54-.72-.55h-.61c-.21 0-.56.08-.85.4-.29.32-1.12 1.09-1.12 2.67 0 1.57 1.15 3.09 1.31 3.31.16.21 2.26 3.45 5.47 4.84.76.33 1.36.53 1.82.67.77.24 1.46.21 2.01.13.61-.09 1.89-.77 2.16-1.52.27-.75.27-1.39.19-1.52-.08-.13-.29-.21-.61-.37Z"/>
                        </svg>
                        <span>Consultar por WhatsApp</span>
                    </a>
                @endif

                @if ($instagramHref)
                    <a
                        href="{{ $instagramHref }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center rounded-full border border-sage-300 bg-white hover:bg-sage-50 px-5 py-2.5 text-sm font-semibold text-sage-800 transition"
                    >
                        {{ $configuracion->instagram }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
