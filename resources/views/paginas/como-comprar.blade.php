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

        <div class="mt-5 rounded-3xl border border-sage-200/70 bg-white p-6 sm:p-8 shadow-soft space-y-6">
            <div>
                <span class="font-script text-2xl text-terracotta-500">Información útil</span>
                <h1 class="font-serif text-3xl sm:text-4xl font-bold text-sage-900 mt-0.5">
                    Cómo comprar, envíos y horarios
                </h1>
                <p class="mt-2 text-sm sm:text-base text-sage-600">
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

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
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

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <a
                    href="{{ route('catalogo.index') }}"
                    class="inline-flex items-center rounded-full bg-sage-500 hover:bg-sage-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition"
                >
                    Ir al catálogo
                </a>

                @if ($configuracion->whatsappEfectivo() !== '')
                    <a
                        href="{{ $whatsappHref }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center rounded-full bg-terracotta-500 hover:bg-terracotta-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition"
                    >
                        Consultar por WhatsApp
                    </a>
                @endif

                @if ($instagramHref)
                    <a
                        href="{{ $instagramHref }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center rounded-full border border-sage-300 bg-white hover:bg-sage-50 px-5 py-2.5 text-sm font-semibold text-sage-800 transition"
                    >
                        {{ $configuracion->instagram }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
