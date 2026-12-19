@php
    $config = $configuracion ?? \App\Models\Configuracion::actual();
    $tituloPagina = trim(($title ?? '') !== '' ? $title . ' · ' . $config->nombre_negocio : $config->nombre_negocio . ' · Congelados 100% Veganos');
    $metaDescription = $description ?? ($config->mensaje_bienvenida ?: 'Comidas congeladas 100% veganas, caseras y listas para tu freezer. Armá tu pedido online y envialo por WhatsApp.');
    $ogImageUrl = $ogImage ?? ($config->logoUrl() ? url($config->logoUrl()) : null);
    $whatsappHref = whatsapp_url($config->whatsappEfectivo(), 'Hola! Te escribo desde el catálogo web de ' . $config->nombre_negocio);
    $instagramHref = $config->instagramUrl();
    $categoriasFooter = app(\App\Services\CatalogoCacheService::class)->obtenerCategoriasConProductos()->take(6);
    $waNumero = $config->whatsappEfectivo();
    $waLegible = (str_starts_with($waNumero, '549') && strlen($waNumero) === 13)
        ? '+54 9 ' . substr($waNumero, 3, 4) . ' ' . substr($waNumero, 7, 2) . '-' . substr($waNumero, 9)
        : ($waNumero !== '' ? '+' . $waNumero : '');
@endphp
<!DOCTYPE html>
<html lang="es-AR" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#6B8E4E">

    <title>{{ $tituloPagina }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    @if ($config->logoUrl())
        <link rel="icon" type="image/png" href="{{ $config->logoUrl() }}">
    @endif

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
<body class="min-h-screen flex flex-col bg-cream-100 text-sage-900 font-sans antialiased selection:bg-honey-200 selection:text-sage-900 overflow-x-hidden">

    {{-- Barra de anuncios superior cálida --}}
    <div class="bg-sage-600 text-cream-50 text-xs sm:text-sm py-2 px-4 text-center font-medium tracking-wide">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-center gap-x-3 gap-y-1">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-1.5 w-1.5 rounded-full bg-honey-300"></span>
                Comidas congeladas 100% veganas
            </span>
            <span class="hidden sm:inline text-sage-300">•</span>
            <span class="inline-flex items-center gap-1.5 text-honey-100 font-semibold">
                Envíos a coordinar por WhatsApp
            </span>
            @if ($config->pedido_minimo)
                <span class="hidden md:inline text-sage-300">•</span>
                <span class="hidden md:inline text-cream-100">
                    Pedido mínimo {{ formato_ars($config->pedido_minimo) }}
                </span>
            @endif
        </div>
    </div>

    {{-- Header sticky luminoso --}}
    <header
        x-data="{ menuAbierto: false }"
        class="sticky top-0 z-40 bg-cream-50/95 backdrop-blur-md border-b border-cream-200 transition-all"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20 sm:h-24 gap-3">
                {{-- Botón menú móvil --}}
                <button
                    type="button"
                    @click="menuAbierto = !menuAbierto"
                    :aria-expanded="menuAbierto.toString()"
                    aria-label="Abrir menú"
                    class="lg:hidden p-2 -ml-2 rounded-xl text-sage-700 hover:bg-sage-50 transition"
                >
                    <svg x-show="!menuAbierto" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <svg x-show="menuAbierto" x-cloak class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>

                {{-- Logo artesanal + marca --}}
                <a href="{{ route('catalogo.index') }}" class="flex items-center gap-3 sm:gap-4 group min-w-0">
                    <x-logo :configuracion="$config" size="h-16 sm:h-20 group-hover:scale-105 transition-transform duration-300" />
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
                <nav class="hidden lg:flex items-center gap-8 text-sm font-semibold text-sage-700">
                    <a
                        href="{{ route('catalogo.index') }}#catalogo"
                        class="hover:text-terracotta-500 transition {{ request()->routeIs('catalogo.index') ? 'text-sage-900' : '' }}"
                    >
                        Catálogo
                    </a>
                    <a
                        href="{{ route('catalogo.index') }}#como-funciona"
                        class="hover:text-terracotta-500 transition"
                    >
                        Cómo funciona
                    </a>
                    <a
                        href="{{ route('paginas.como-comprar') }}"
                        class="hover:text-terracotta-500 transition {{ request()->routeIs('paginas.como-comprar') ? 'text-terracotta-600' : '' }}"
                    >
                        Envíos y horarios
                    </a>
                </nav>

                {{-- Carrito + Log in discreto al costado --}}
                <div class="flex items-center gap-3 shrink-0">
                    <button
                        type="button"
                        x-data
                        @click="$store.cart ? $store.cart.abrirDrawer() : $dispatch('olla:open-cart')"
                        :class="$store.cart && $store.cart.pulsando ? 'scale-105 ring-2 ring-honey-300' : ''"
                        class="relative inline-flex items-center gap-2 bg-sage-500 hover:bg-sage-600 text-white px-3.5 sm:px-4 py-2.5 rounded-full font-semibold text-sm shadow-sm transition-all duration-200 active:scale-95"
                        aria-label="Abrir mi pedido"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z" />
                        </svg>
                        <span class="hidden sm:inline">Mi Pedido</span>
                        <span
                            x-text="$store.cart ? $store.cart.totalUnidades : 0"
                            class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 text-xs font-bold bg-honey-200 text-sage-900 rounded-full"
                        >0</span>
                        <span
                            x-show="$store.cart && $store.cart.totalUnidades > 0"
                            x-cloak
                            x-text="$store.cart ? $store.cart.subtotalFormateado : ''"
                            class="text-xs font-bold text-honey-100 border-l border-white/25 pl-2"
                        ></span>
                    </button>

                    <a
                        href="{{ url('/admin') }}"
                        class="hidden sm:inline text-xs font-medium text-sage-500 hover:text-sage-800 transition pl-1"
                    >
                        Log in
                    </a>
                </div>
            </div>
        </div>

        {{-- Menú Móvil Desplegable --}}
        <div
            x-show="menuAbierto"
            x-cloak
            x-transition.opacity.duration.150ms
            class="lg:hidden bg-cream-50 border-t border-cream-200 px-4 pt-2 pb-4 space-y-1 shadow-lg"
        >
            <a href="{{ route('catalogo.index') }}#catalogo" @click="menuAbierto = false" class="block px-3 py-2.5 rounded-xl text-sm font-semibold text-sage-800 hover:bg-sage-50 transition">
                Catálogo completo
            </a>
            <a href="{{ route('catalogo.index') }}#como-funciona" @click="menuAbierto = false" class="block px-3 py-2.5 rounded-xl text-sm font-semibold text-sage-800 hover:bg-sage-50 transition">
                Cómo funciona
            </a>
            <a href="{{ route('paginas.como-comprar') }}" @click="menuAbierto = false" class="block px-3 py-2.5 rounded-xl text-sm font-semibold text-sage-800 hover:bg-sage-50 transition">
                Cómo comprar, envíos y horarios
            </a>
            <a href="{{ url('/admin') }}" @click="menuAbierto = false" class="block px-3 py-2.5 rounded-xl text-xs font-medium text-sage-500 hover:text-sage-800 hover:bg-sage-50 transition border-t border-cream-200 mt-1 pt-3">
                Log in
            </a>
        </div>
    </header>

    {{-- Contenido principal --}}
    <main class="flex-1">
        {{ $slot }}
    </main>

    {{-- Footer cálido artesanal en 4 columnas (pegado a la foto full-width en la Home) --}}
    <footer class="{{ request()->routeIs('catalogo.index') ? 'mt-0' : 'mt-14' }} bg-sage-700 text-cream-100 pt-12 pb-20 sm:pb-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-5 gap-y-8 sm:gap-8 pb-9 border-b border-sage-600/80 text-center sm:text-left">
                {{-- Columna 1: Logo + marca --}}
                <div class="flex flex-col items-center sm:items-start gap-2.5">
                    <a href="{{ route('catalogo.index') }}" class="inline-flex flex-col items-center sm:items-start gap-2 group">
                        <x-logo :configuracion="$config" size="h-24 sm:h-32 group-hover:scale-105 transition-transform" />
                        <div class="flex flex-col">
                            <span class="font-serif font-bold text-base sm:text-lg tracking-tight text-cream-50 leading-none">
                                LA OLLA VEGANA
                            </span>
                            <span class="font-script text-honey-200 text-lg sm:text-xl leading-none mt-1">
                                By Ceci
                            </span>
                        </div>
                    </a>
                </div>

                {{-- Columna 2: Menú (6 categorías principales + Ver todo) --}}
                <div>
                    <h4 class="font-serif text-base font-bold text-cream-50 mb-3.5">Menú</h4>
                    <ul class="space-y-2 text-xs sm:text-sm text-sage-100/90">
                        @foreach ($categoriasFooter as $catFooter)
                            <li>
                                <a
                                    href="{{ route('catalogo.index', ['categoria' => $catFooter->slug]) }}#catalogo"
                                    class="hover:text-honey-200 transition"
                                >
                                    {{ $catFooter->nombre }}
                                </a>
                            </li>
                        @endforeach
                        <li class="pt-1">
                            <a
                                href="{{ route('catalogo.index') }}#catalogo"
                                class="inline-flex items-center gap-1 font-semibold text-honey-200 hover:text-white transition"
                            >
                                <span>Ver todo el catálogo</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        </li>
                    </ul>
                </div>

                {{-- Columna 3: Ayuda --}}
                <div>
                    <h4 class="font-serif text-base font-bold text-cream-50 mb-3.5">Ayuda</h4>
                    <ul class="space-y-2.5 text-xs sm:text-sm text-sage-100/90">
                        <li>
                            <a href="{{ route('paginas.como-comprar') }}#preguntas-frecuentes" class="hover:text-honey-200 transition">
                                Preguntas frecuentes
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('paginas.como-comprar') }}" class="hover:text-honey-200 transition">
                                Cómo comprar
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('paginas.como-comprar') }}#envios-horarios" class="hover:text-honey-200 transition">
                                Envíos y horarios
                            </a>
                        </li>
                    </ul>
                </div>

                {{-- Columna 4: Contacto (Celular/WhatsApp + Instagram) --}}
                <div>
                    <h4 class="font-serif text-base font-bold text-cream-50 mb-3.5">Contacto</h4>
                    <ul class="space-y-3 text-xs sm:text-sm text-sage-100/90">
                        @if ($waNumero !== '')
                            <li>
                                <a
                                    href="{{ $whatsappHref }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex flex-wrap items-center justify-center sm:justify-start gap-x-2 gap-y-1 hover:text-honey-200 transition"
                                >
                                    <svg class="h-4 w-4 fill-current text-[#25D366] shrink-0" viewBox="0 0 32 32" aria-hidden="true">
                                        <path d="M16.002 3.2c-7.06 0-12.8 5.74-12.8 12.8 0 2.26.59 4.47 1.71 6.41L3.1 28.9l6.66-1.75a12.74 12.74 0 0 0 6.24 1.63h.01c7.06 0 12.8-5.74 12.8-12.8 0-3.42-1.33-6.63-3.75-9.05A12.72 12.72 0 0 0 16.002 3.2Zm0 23.43h-.01a10.6 10.6 0 0 1-5.41-1.48l-.39-.23-3.95 1.04 1.06-3.85-.25-.4a10.6 10.6 0 0 1-1.63-5.65c0-5.87 4.78-10.64 10.65-10.64 2.84 0 5.52 1.11 7.53 3.12a10.57 10.57 0 0 1 3.11 7.53c0 5.87-4.78 10.66-10.71 10.66Zm5.84-7.97c-.32-.16-1.89-.93-2.19-1.04-.29-.11-.51-.16-.72.16-.21.32-.83 1.04-1.01 1.25-.19.21-.37.24-.69.08-.32-.16-1.35-.5-2.57-1.59-.95-.85-1.59-1.9-1.78-2.22-.19-.32-.02-.49.14-.65.14-.14.32-.37.48-.56.16-.19.21-.32.32-.53.11-.21.05-.4-.03-.56-.08-.16-.72-1.74-.99-2.38-.26-.63-.53-.54-.72-.55h-.61c-.21 0-.56.08-.85.4-.29.32-1.12 1.09-1.12 2.67 0 1.57 1.15 3.09 1.31 3.31.16.21 2.26 3.45 5.47 4.84.76.33 1.36.53 1.82.67.77.24 1.46.21 2.01.13.61-.09 1.89-.77 2.16-1.52.27-.75.27-1.39.19-1.52-.08-.13-.29-.21-.61-.37Z"/>
                                    </svg>
                                    <span>{{ $waLegible }}</span>
                                </a>
                            </li>
                        @endif

                        @if ($instagramHref)
                            <li>
                                <a
                                    href="{{ $instagramHref }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex flex-wrap items-center justify-center sm:justify-start gap-x-2 gap-y-1 hover:text-honey-200 transition"
                                >
                                    <svg class="h-4 w-4 fill-current text-honey-200 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                                    </svg>
                                    <span>{{ $config->instagram }}</span>
                                </a>
                            </li>
                        @endif

                        <li class="pt-1 text-xs text-honey-100/90">
                            Envíos a coordinar · Retiro disponible
                        </li>
                    </ul>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-sage-200 text-center sm:text-left">
                <p>&copy; {{ date('Y') }} {{ $config->nombre_negocio }}. Todos los derechos reservados.</p>
                <div class="flex flex-wrap items-center justify-center gap-4">
                    <p class="text-honey-100">Precios en ARS · Envíos a coordinar</p>
                    <a href="{{ url('/admin') }}" class="text-sage-200 hover:text-white underline underline-offset-2 transition">
                        Log in
                    </a>
                </div>
            </div>

            <div class="mt-4 pt-4 border-t border-sage-600/50 text-center text-[11px] text-sage-200/80">
                Desarrollado por
                <a
                    href="https://www.linkedin.com/in/fernando-garcia-68b869163/"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="font-semibold text-cream-50 hover:text-honey-200 underline underline-offset-2 transition"
                >
                    Fernando Garcia
                </a>
            </div>
        </div>
    </footer>

    {{-- Botón flotante oficial de WhatsApp (solo ícono en desktop para no tapar contenido) --}}
    @if ($config->whatsappEfectivo() !== '')
        <a
            href="{{ $whatsappHref }}"
            target="_blank"
            rel="noopener noreferrer"
            title="Consultar por WhatsApp"
            aria-label="Consultar por WhatsApp"
            class="hidden sm:flex fixed bottom-5 right-5 z-40 h-13 w-13 h-[52px] w-[52px] items-center justify-center rounded-full bg-[#25D366] hover:bg-[#1EBE5D] text-white shadow-lg ring-2 ring-white transition hover:scale-105"
        >
            <svg class="h-7 w-7 fill-current" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M16.002 3.2c-7.06 0-12.8 5.74-12.8 12.8 0 2.26.59 4.47 1.71 6.41L3.1 28.9l6.66-1.75a12.74 12.74 0 0 0 6.24 1.63h.01c7.06 0 12.8-5.74 12.8-12.8 0-3.42-1.33-6.63-3.75-9.05A12.72 12.72 0 0 0 16.002 3.2Zm0 23.43h-.01a10.6 10.6 0 0 1-5.41-1.48l-.39-.23-3.95 1.04 1.06-3.85-.25-.4a10.6 10.6 0 0 1-1.63-5.65c0-5.87 4.78-10.64 10.65-10.64 2.84 0 5.52 1.11 7.53 3.12a10.57 10.57 0 0 1 3.11 7.53c0 5.87-4.78 10.66-10.71 10.66Zm5.84-7.97c-.32-.16-1.89-.93-2.19-1.04-.29-.11-.51-.16-.72.16-.21.32-.83 1.04-1.01 1.25-.19.21-.37.24-.69.08-.32-.16-1.35-.5-2.57-1.59-.95-.85-1.59-1.9-1.78-2.22-.19-.32-.02-.49.14-.65.14-.14.32-.37.48-.56.16-.19.21-.32.32-.53.11-.21.05-.4-.03-.56-.08-.16-.72-1.74-.99-2.38-.26-.63-.53-.54-.72-.55h-.61c-.21 0-.56.08-.85.4-.29.32-1.12 1.09-1.12 2.67 0 1.57 1.15 3.09 1.31 3.31.16.21 2.26 3.45 5.47 4.84.76.33 1.36.53 1.82.67.77.24 1.46.21 2.01.13.61-.09 1.89-.77 2.16-1.52.27-.75.27-1.39.19-1.52-.08-.13-.29-.21-.61-.37Z"/>
            </svg>
        </a>
    @endif

    <x-carrito-drawer :configuracion="$config" />
    @stack('modals')
</body>
</html>
