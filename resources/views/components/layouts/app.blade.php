@php
    $config = $configuracion ?? \App\Models\Configuracion::actual();
    $tituloPagina = trim(($title ?? '') !== '' ? $title . ' · ' . $config->nombre_negocio : $config->nombre_negocio . ' · Congelados 100% Veganos');
    $metaDescription = $description ?? ($config->mensaje_bienvenida ?: 'Comidas congeladas 100% veganas, caseras y listas para tu freezer. Armá tu pedido online y envialo por WhatsApp.');
    $ogImageUrl = $ogImage ?? ($config->logoUrl() ? url($config->logoUrl()) : null);
    $whatsappHref = whatsapp_url($config->whatsappEfectivo(), 'Hola! Te escribo desde el catálogo web de ' . $config->nombre_negocio);
    $instagramHref = $config->instagramUrl();
@endphp
<!DOCTYPE html>
<html lang="es-AR" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#657856">

    <title>{{ $tituloPagina }}</title>
    <meta name="description" content="{{ $metaDescription }}">

    {{-- Open Graph / WhatsApp & Instagram previews --}}
    <meta property="og:locale" content="es_AR">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:site_name" content="{{ $config->nombre_negocio }}">
    <meta property="og:title" content="{{ $tituloPagina }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($ogImageUrl)
        <meta property="og:image" content="{{ $ogImageUrl }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $tituloPagina }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    @if ($ogImageUrl)
        <meta name="twitter:image" content="{{ $ogImageUrl }}">
    @endif

    {{-- Google Fonts: Fraunces (Serif artesanal), Plus Jakarta Sans (UI moderna), Dancing Script (Firma By Ceci) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@600;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script>
        window.__OLLA_CONFIG__ = @js([
            'pedidoMinimo' => $config->pedido_minimo,
        ]);
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-cream-50 text-sage-900 font-sans antialiased selection:bg-sage-200 selection:text-sage-900 overflow-x-hidden">

    {{-- Barra de anuncios superior (adaptada a la operación real) --}}
    <div class="bg-sage-800 text-cream-300 text-xs sm:text-sm py-2 px-4 text-center font-medium tracking-wide">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-center gap-x-3 gap-y-1">
            <span class="inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-sage-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m0-18-3 3m3-3 3 3m-3 15-3-3m3 3 3-3M3 12h18m-18 0 3-3m-3 3 3 3m15-3-3-3m3 3-3 3" />
                </svg>
                Comidas congeladas 100% veganas
            </span>
            <span class="hidden sm:inline text-sage-500">•</span>
            <span class="inline-flex items-center gap-1.5 text-white">
                Envíos a coordinar por WhatsApp
            </span>
            @if ($config->pedido_minimo)
                <span class="hidden md:inline text-sage-500">•</span>
                <span class="hidden md:inline text-cream-300">
                    Pedido mínimo {{ formato_ars($config->pedido_minimo) }}
                </span>
            @endif
        </div>
    </div>

    {{-- Header sticky --}}
    <header
        x-data="{ menuAbierto: false }"
        class="sticky top-0 z-40 bg-cream-50/90 backdrop-blur-md border-b border-sage-200/70 transition-all"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-[72px] sm:h-20 gap-3">
                {{-- Botón menú móvil --}}
                <button
                    type="button"
                    @click="menuAbierto = !menuAbierto"
                    :aria-expanded="menuAbierto.toString()"
                    aria-label="Abrir menú"
                    class="lg:hidden p-2 -ml-2 rounded-xl text-sage-800 hover:bg-sage-100 transition"
                >
                    <svg x-show="!menuAbierto" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <svg x-show="menuAbierto" x-cloak class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>

                {{-- Logo artesanal + marca --}}
                <a href="{{ route('catalogo.index') }}" class="flex items-center gap-2.5 sm:gap-3 group min-w-0">
                    <x-logo :configuracion="$config" size="w-11 h-11 sm:w-12 sm:h-12 group-hover:scale-105 transition-transform duration-300" />
                    <div class="flex flex-col min-w-0">
                        <span class="font-serif font-bold text-base sm:text-xl tracking-tight text-sage-800 leading-none truncate">
                            LA OLLA VEGANA
                        </span>
                        <span class="font-script text-terracotta-500 text-base sm:text-lg leading-none mt-0.5">
                            By Ceci
                        </span>
                    </div>
                </a>

                {{-- Links de navegación Desktop --}}
                <nav class="hidden lg:flex items-center gap-8 text-sm font-medium text-sage-700">
                    <a
                        href="{{ route('catalogo.index') }}#catalogo"
                        class="hover:text-terracotta-600 transition {{ request()->routeIs('catalogo.index') ? 'text-sage-900 font-semibold' : '' }}"
                    >
                        Catálogo
                    </a>
                    <a
                        href="{{ route('catalogo.index') }}#como-funciona"
                        class="hover:text-terracotta-600 transition"
                    >
                        Cómo funciona
                    </a>
                    <a
                        href="{{ route('paginas.como-comprar') }}"
                        class="hover:text-terracotta-600 transition {{ request()->routeIs('paginas.como-comprar') ? 'text-terracotta-600 font-semibold' : '' }}"
                    >
                        Envíos y horarios
                    </a>
                </nav>

                {{-- Botón Carrito --}}
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        x-data
                        @click="$store.cart ? $store.cart.abrirDrawer() : $dispatch('olla:open-cart')"
                        class="relative inline-flex items-center gap-2 bg-sage-500 hover:bg-sage-600 text-cream-50 px-3.5 sm:px-4 py-2.5 rounded-full font-semibold text-sm shadow-sm transition active:scale-95"
                        aria-label="Abrir mi pedido"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z" />
                        </svg>
                        <span class="hidden sm:inline">Mi Pedido</span>
                        <span
                            x-text="$store.cart ? $store.cart.totalUnidades : 0"
                            class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 text-xs font-bold bg-cream-300 text-sage-900 rounded-full"
                        >0</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Menú Móvil Desplegable --}}
        <div
            x-show="menuAbierto"
            x-cloak
            x-transition.opacity.duration.150ms
            class="lg:hidden bg-cream-50 border-t border-sage-200 px-4 pt-2 pb-4 space-y-1 shadow-lg"
        >
            <a href="{{ route('catalogo.index') }}#catalogo" @click="menuAbierto = false" class="block px-3 py-2.5 rounded-xl text-sm font-semibold text-sage-800 hover:bg-sage-100 transition">
                Catálogo completo
            </a>
            <a href="{{ route('catalogo.index') }}#como-funciona" @click="menuAbierto = false" class="block px-3 py-2.5 rounded-xl text-sm font-semibold text-sage-800 hover:bg-sage-100 transition">
                Cómo funciona
            </a>
            <a href="{{ route('paginas.como-comprar') }}" @click="menuAbierto = false" class="block px-3 py-2.5 rounded-xl text-sm font-semibold text-sage-800 hover:bg-sage-100 transition">
                Cómo comprar, envíos y horarios
            </a>
        </div>
    </header>

    {{-- Contenido principal --}}
    <main class="flex-1">
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="mt-14 bg-sage-900 text-sage-200 pt-12 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 pb-8 border-b border-sage-800">
                {{-- Marca --}}
                <div class="space-y-2.5">
                    <div class="flex items-center gap-3">
                        <x-logo :configuracion="$config" size="w-11 h-11" />
                        <div>
                            <p class="font-serif font-bold text-lg text-cream-300 leading-none">LA OLLA VEGANA</p>
                            <p class="font-script text-xl text-terracotta-400 leading-none mt-1">By Ceci</p>
                        </div>
                    </div>
                    <p class="text-xs text-sage-300 leading-relaxed max-w-xs">
                        Comidas congeladas artesanales 100% veganas. Armás tu pedido acá y lo enviás directo por WhatsApp.
                    </p>
                </div>

                {{-- Enlaces y horarios --}}
                <div>
                    <h4 class="font-semibold text-white text-sm mb-3">Entregas y Retiros</h4>
                    <ul class="space-y-2 text-xs text-sage-300">
                        <li class="flex items-start gap-2">
                            <span class="text-terracotta-400 font-bold">•</span>
                            <span><strong class="text-cream-300">Envíos a coordinar</strong> — el total del pedido no incluye envío.</span>
                        </li>
                        @if (filled($config->horarios))
                            <li class="flex items-start gap-2">
                                <span class="text-terracotta-400 font-bold">•</span>
                                <span class="whitespace-pre-line">{{ $config->horarios }}</span>
                            </li>
                        @endif
                        <li>
                            <a href="{{ route('paginas.como-comprar') }}" class="inline-flex items-center gap-1 text-cream-300 hover:text-white underline underline-offset-2 transition">
                                Ver cómo comprar y horarios →
                            </a>
                        </li>
                    </ul>
                </div>

                {{-- Contacto directo --}}
                <div>
                    <h4 class="font-semibold text-white text-sm mb-3">Contacto directo</h4>
                    <div class="flex flex-wrap gap-2.5">
                        @if ($config->whatsappEfectivo() !== '')
                            <a
                                href="{{ $whatsappHref }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 bg-terracotta-500 hover:bg-terracotta-600 text-white px-4 py-2.5 rounded-full text-xs font-semibold shadow-sm transition"
                            >
                                <span>Escribir por WhatsApp</span>
                            </a>
                        @endif

                        @if ($instagramHref)
                            <a
                                href="{{ $instagramHref }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 bg-sage-800 hover:bg-sage-700 border border-sage-700 text-cream-300 px-4 py-2.5 rounded-full text-xs font-semibold transition"
                            >
                                <span>Instagram {{ $config->instagram }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-sage-400">
                <p>&copy; {{ date('Y') }} {{ $config->nombre_negocio }}. Todos los derechos reservados.</p>
                <p class="text-sage-300">Precios en ARS · Envíos a coordinar</p>
            </div>
        </div>
    </footer>

    <x-carrito-drawer :configuracion="$config" />
    @stack('modals')
</body>
</html>
