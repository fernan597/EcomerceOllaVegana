@php
    $indiceBusqueda = [];
    $totalProductos = 0;
    foreach ($categorias as $cat) {
        foreach ($cat->productos as $prod) {
            $totalProductos++;
            $indiceBusqueda[$prod->id] = [
                'cat' => $cat->slug,
                'texto' => mb_strtolower(
                    $prod->nombre . ' ' . ($prod->descripcion ?? '') . ' ' . $cat->nombre . ' ' . ($cat->nota ?? '')
                ),
            ];
        }
    }

    $slides = [
        [
            'etiqueta' => 'Cocina artesanal 100% vegetal',
            'titulo' => 'Comida casera vegana,',
            'destacado' => 'lista en tu freezer.',
            'subtitulo' => $configuracion->mensaje_bienvenida ?: 'Empanadas, pizzas, hamburguesas, milanesas y más. Elaboración artesanal, lista para calentar y disfrutar.',
            'cta_texto' => 'Ver catálogo',
            'cta_url' => '#catalogo',
            'imagen' => 'https://images.unsplash.com/photo-1547592166-23ac45744acd?auto=format&fit=crop&w=1400&q=80',
        ],
        [
            'etiqueta' => 'Directo del freezer a tu mesa',
            'titulo' => 'Resolvé tus comidas',
            'destacado' => 'en pocos minutos.',
            'subtitulo' => 'Elegí por docena, media docena, kilo o unidad. Armás tu pedido acá y lo enviás directo por WhatsApp.',
            'cta_texto' => 'Explorar sabores',
            'cta_url' => '#catalogo',
            'imagen' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=1400&q=80',
        ],
        [
            'etiqueta' => 'Envíos a coordinar · Retiro disponible',
            'titulo' => 'Hecho a mano,',
            'destacado' => '100% plant-based.',
            'subtitulo' => 'Sin conservantes ni ultraprocesados. Consultá horarios y zonas de entrega o coordiná tu retiro por WhatsApp.',
            'cta_texto' => 'Cómo comprar y horarios',
            'cta_url' => route('paginas.como-comprar'),
            'imagen' => 'https://images.unsplash.com/photo-1556910103-1c02745aae4d?auto=format&fit=crop&w=1400&q=80',
        ],
    ];
@endphp

<x-layouts.app :configuracion="$configuracion">
    <div
        x-data="{
            busqueda: '',
            categoriaActiva: 'todas',
            indice: @js($indiceBusqueda),
            normalizar(str) {
                return (str || '')
                    .toString()
                    .toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .trim();
            },
            coincideProducto(id) {
                const entry = this.indice[id];
                if (!entry) return false;
                if (this.categoriaActiva !== 'todas' && entry.cat !== this.categoriaActiva) {
                    return false;
                }
                const q = this.normalizar(this.busqueda);
                if (!q) return true;
                return this.normalizar(entry.texto).includes(q);
            },
            categoriaVisible(slug) {
                if (this.categoriaActiva !== 'todas' && this.categoriaActiva !== slug) {
                    return false;
                }
                const q = this.normalizar(this.busqueda);
                if (!q) return true;
                return Object.values(this.indice).some(
                    entry => entry.cat === slug && this.normalizar(entry.texto).includes(q)
                );
            },
            get hayResultados() {
                return Object.keys(this.indice).some(id => this.coincideProducto(id));
            },
            seleccionarCategoria(slug) {
                this.categoriaActiva = slug;
                this.$nextTick(() => {
                    const el = slug === 'todas'
                        ? document.getElementById('catalogo')
                        : (document.getElementById('cat-' + slug) || document.getElementById('catalogo'));
                    if (el) {
                        const top = el.getBoundingClientRect().top + window.scrollY - 104;
                        window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
                    }
                });
            },
            limpiarFiltros() {
                this.busqueda = '';
                this.categoriaActiva = 'todas';
            }
        }"
    >
        {{-- ==================== 1. CAROUSEL HERO PROFESIONAL ==================== --}}
        <section
            x-data="{
                slides: @js($slides),
                actual: 0,
                pausado: false,
                timer: null,
                touchStartX: 0,
                init() {
                    this.iniciarAutoplay();
                },
                iniciarAutoplay() {
                    this.detenerAutoplay();
                    this.timer = setInterval(() => {
                        if (!this.pausado) this.siguiente();
                    }, 5500);
                },
                detenerAutoplay() {
                    if (this.timer) clearInterval(this.timer);
                },
                siguiente() {
                    this.actual = (this.actual + 1) % this.slides.length;
                },
                anterior() {
                    this.actual = (this.actual - 1 + this.slides.length) % this.slides.length;
                },
                irA(idx) {
                    this.actual = idx;
                    this.iniciarAutoplay();
                },
                onTouchStart(e) {
                    this.touchStartX = e.changedTouches[0].screenX;
                },
                onTouchEnd(e) {
                    const diff = this.touchStartX - e.changedTouches[0].screenX;
                    if (Math.abs(diff) > 45) {
                        diff > 0 ? this.siguiente() : this.anterior();
                        this.iniciarAutoplay();
                    }
                }
            }"
            @mouseenter="pausado = true"
            @mouseleave="pausado = false"
            @touchstart.passive="onTouchStart($event)"
            @touchend.passive="onTouchEnd($event)"
            class="relative overflow-hidden bg-sage-800 text-cream-50"
            aria-label="Destacados de La Olla Vegana"
        >
            <div class="relative h-[380px] sm:h-[440px] lg:h-[500px] w-full">
                <template x-for="(slide, idx) in slides" :key="idx">
                    <div
                        x-show="actual === idx"
                        x-transition:enter="transition ease-out duration-500"
                        x-transition:enter-start="opacity-0 scale-[1.02]"
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-300"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="absolute inset-0"
                    >
                        {{-- Imagen de fondo con fallback sólido a sage --}}
                        <img
                            :src="slide.imagen"
                            :alt="slide.titulo + ' ' + slide.destacado"
                            class="h-full w-full object-cover"
                            onerror="this.style.display='none'"
                        />
                        {{-- Overlay editorial de alto contraste --}}
                        <div class="absolute inset-0 bg-gradient-to-r from-sage-900/90 via-sage-900/65 to-sage-900/25"></div>
                        <div class="absolute inset-0 bg-gradient-to-t from-sage-900/60 via-transparent to-transparent"></div>

                        {{-- Contenido del slide --}}
                        <div class="relative z-10 h-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center">
                            <div class="max-w-2xl space-y-4 sm:space-y-5">
                                <div class="inline-flex items-center gap-2 bg-sage-800/80 backdrop-blur-sm border border-cream-300/30 text-cream-300 px-3.5 py-1.5 rounded-full text-xs font-medium">
                                    <span x-text="slide.etiqueta"></span>
                                    <span class="text-sage-400">•</span>
                                    <span class="font-script text-sm text-cream-100">By Ceci</span>
                                </div>

                                <h1 class="font-serif text-3xl sm:text-5xl lg:text-6xl font-bold leading-[1.08] text-cream-50">
                                    <span x-text="slide.titulo"></span>
                                    <span class="block text-cream-300 mt-1" x-text="slide.destacado"></span>
                                </h1>

                                <p class="text-sm sm:text-base lg:text-lg text-sage-100/95 max-w-xl leading-relaxed" x-text="slide.subtitulo"></p>

                                <div class="flex flex-wrap items-center gap-3 pt-1">
                                    <a
                                        :href="slide.cta_url"
                                        class="inline-flex items-center gap-2 bg-terracotta-500 hover:bg-terracotta-600 text-white px-6 py-3 rounded-full text-sm sm:text-base font-semibold shadow-lg transition transform hover:-translate-y-0.5"
                                    >
                                        <span x-text="slide.cta_texto"></span>
                                        <span aria-hidden="true">→</span>
                                    </a>
                                    <a
                                        href="{{ route('paginas.como-comprar') }}"
                                        class="inline-flex items-center gap-2 bg-cream-50/15 hover:bg-cream-50/25 backdrop-blur-sm border border-cream-300/35 text-cream-50 px-5 py-3 rounded-full text-sm font-semibold transition"
                                    >
                                        Envíos y horarios
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Flechas laterales (desktop/tablet) --}}
                <button
                    type="button"
                    @click="anterior(); iniciarAutoplay()"
                    aria-label="Imagen anterior"
                    class="hidden sm:flex absolute left-4 lg:left-6 top-1/2 -translate-y-1/2 z-20 h-11 w-11 items-center justify-center rounded-full bg-sage-900/55 hover:bg-sage-900/80 border border-cream-300/25 text-cream-50 backdrop-blur-sm transition"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                    </svg>
                </button>
                <button
                    type="button"
                    @click="siguiente(); iniciarAutoplay()"
                    aria-label="Imagen siguiente"
                    class="hidden sm:flex absolute right-4 lg:right-6 top-1/2 -translate-y-1/2 z-20 h-11 w-11 items-center justify-center rounded-full bg-sage-900/55 hover:bg-sage-900/80 border border-cream-300/25 text-cream-50 backdrop-blur-sm transition"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </button>

                {{-- Indicadores inferiores --}}
                <div class="absolute bottom-5 inset-x-0 z-20 flex items-center justify-center gap-2">
                    <template x-for="(slide, idx) in slides" :key="'dot-' + idx">
                        <button
                            type="button"
                            @click="irA(idx)"
                            :aria-label="'Ir a diapositiva ' + (idx + 1)"
                            :class="actual === idx ? 'w-8 bg-cream-300' : 'w-2.5 bg-cream-50/45 hover:bg-cream-50/75'"
                            class="h-2.5 rounded-full transition-all duration-300"
                        ></button>
                    </template>
                </div>
            </div>
        </section>

        {{-- ==================== 2. PASOS PARA COMPRAR (ABAJO DEL CAROUSEL) ==================== --}}
        <section id="como-funciona" class="bg-cream-100 border-b border-sage-200/70 py-8 sm:py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
                    <div>
                        <span class="text-terracotta-500 font-semibold text-[11px] uppercase tracking-wider">Simple y rápido</span>
                        <h2 class="font-serif text-xl sm:text-2xl font-bold text-sage-900">
                            ¿Cómo hacer tu pedido?
                        </h2>
                    </div>
                    <a href="{{ route('paginas.como-comprar') }}" class="text-xs font-semibold text-sage-700 hover:text-terracotta-600 underline underline-offset-2 transition">
                        Ver horarios y zonas de envío →
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
                    <div class="flex items-start gap-4 rounded-2xl bg-white p-4 sm:p-5 border border-sage-200/70 shadow-card">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sage-100 font-serif text-lg font-bold text-sage-700">
                            1
                        </div>
                        <div>
                            <h3 class="font-serif text-base font-bold text-sage-900">Elegís tus favoritos</h3>
                            <p class="mt-0.5 text-xs sm:text-[13px] text-sage-600 leading-relaxed">
                                Recorré las categorías, seleccioná presentación y cantidad y sumalos a tu pedido.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 rounded-2xl bg-white p-4 sm:p-5 border border-sage-200/70 shadow-card">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-terracotta-100 font-serif text-lg font-bold text-terracotta-600">
                            2
                        </div>
                        <div>
                            <h3 class="font-serif text-base font-bold text-sage-900">Enviás por WhatsApp</h3>
                            <p class="mt-0.5 text-xs sm:text-[13px] text-sage-600 leading-relaxed">
                                Completás tus datos y se abre WhatsApp listo para coordinar envío o retiro con Ceci.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 rounded-2xl bg-white p-4 sm:p-5 border border-sage-200/70 shadow-card">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-cream-200 font-serif text-lg font-bold text-sage-800">
                            3
                        </div>
                        <div>
                            <h3 class="font-serif text-base font-bold text-sage-900">Calentás y disfrutás</h3>
                            <p class="mt-0.5 text-xs sm:text-[13px] text-sage-600 leading-relaxed">
                                Comida 100% vegana y casera lista en tu freezer para resolver cualquier comida.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ==================== 3. CATÁLOGO: CATEGORÍAS A LA IZQUIERDA + TARJETAS AL COSTADO ==================== --}}
        <section id="catalogo" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
            {{-- Barra móvil (< lg): buscador + chips horizontales sticky --}}
            <div class="lg:hidden sticky top-[72px] z-30 -mx-4 px-4 py-3 mb-6 bg-cream-50/95 backdrop-blur-md border-b border-sage-200/70 space-y-2.5">
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-sage-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input
                        type="search"
                        x-model.debounce.120ms="busqueda"
                        placeholder="Buscá empanadas, pizzas, milanesas..."
                        aria-label="Buscar productos"
                        class="w-full rounded-full border border-sage-200 bg-white py-2.5 pl-10 pr-9 text-sm text-sage-900 placeholder:text-sage-400 focus:border-sage-500 focus:ring-sage-500"
                    />
                    <button
                        type="button"
                        x-show="busqueda.length > 0"
                        x-cloak
                        @click="busqueda = ''"
                        class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full p-1 text-sage-500"
                        aria-label="Limpiar búsqueda"
                    >✕</button>
                </div>

                <div class="no-scrollbar flex items-center gap-2 overflow-x-auto pb-0.5">
                    <button
                        type="button"
                        @click="seleccionarCategoria('todas')"
                        :class="categoriaActiva === 'todas'
                            ? 'bg-sage-500 text-white border-sage-500 shadow-sm'
                            : 'bg-white text-sage-700 border-sage-200'"
                        class="shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition"
                    >
                        Todos
                    </button>

                    @foreach ($categorias as $categoria)
                        <button
                            type="button"
                            @click="seleccionarCategoria('{{ $categoria->slug }}')"
                            :class="categoriaActiva === '{{ $categoria->slug }}'
                                ? 'bg-sage-500 text-white border-sage-500 shadow-sm'
                                : 'bg-white text-sage-700 border-sage-200'"
                            class="shrink-0 inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition"
                        >
                            <span>{{ $categoria->nombre }}</span>
                            @if ($categoria->nota)
                                <span
                                    :class="categoriaActiva === '{{ $categoria->slug }}' ? 'bg-cream-300 text-sage-900' : 'bg-terracotta-100 text-terracotta-700'"
                                    class="rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none"
                                >
                                    {{ $categoria->nota }}
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Layout principal Desktop: Sidebar vertical izquierda + Tarjetas a la derecha --}}
            <div class="lg:flex lg:items-start lg:gap-8">
                {{-- Sidebar izquierdo sticky (categorías una abajo de la otra) --}}
                <aside class="hidden lg:block w-64 xl:w-72 shrink-0 sticky top-24">
                    <div class="rounded-3xl border border-sage-200/70 bg-white p-5 shadow-card space-y-5">
                        {{-- Buscador --}}
                        <div>
                            <label for="buscador-catalogo" class="block text-xs font-bold uppercase tracking-wider text-sage-500 mb-2">
                                Buscar producto
                            </label>
                            <div class="relative">
                                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-sage-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                </svg>
                                <input
                                    id="buscador-catalogo"
                                    type="search"
                                    x-model.debounce.120ms="busqueda"
                                    placeholder="Empanadas, pizza, tofu..."
                                    class="w-full rounded-2xl border border-sage-200 bg-cream-50 py-2.5 pl-10 pr-8 text-sm text-sage-900 placeholder:text-sage-400 focus:border-sage-500 focus:bg-white focus:ring-sage-500 transition"
                                />
                                <button
                                    type="button"
                                    x-show="busqueda.length > 0"
                                    x-cloak
                                    @click="busqueda = ''"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-full p-1 text-sage-500 hover:bg-sage-100 hover:text-sage-900"
                                    aria-label="Limpiar búsqueda"
                                >✕</button>
                            </div>
                        </div>

                        {{-- Lista vertical de categorías --}}
                        <nav aria-label="Categorías del catálogo">
                            <p class="text-xs font-bold uppercase tracking-wider text-sage-500 mb-2.5">
                                Categorías
                            </p>
                            <ul class="space-y-1 max-h-[calc(100vh-17rem)] overflow-y-auto pr-1 no-scrollbar">
                                <li>
                                    <button
                                        type="button"
                                        @click="seleccionarCategoria('todas')"
                                        :class="categoriaActiva === 'todas'
                                            ? 'bg-sage-500 text-white shadow-sm font-semibold'
                                            : 'text-sage-700 hover:bg-sage-50 hover:text-sage-900 font-medium'"
                                        class="w-full flex items-center justify-between gap-2 rounded-2xl px-3.5 py-2.5 text-left text-sm transition"
                                    >
                                        <span>Todos los productos</span>
                                        <span
                                            :class="categoriaActiva === 'todas' ? 'bg-sage-700/70 text-cream-300' : 'bg-sage-100 text-sage-600'"
                                            class="rounded-full px-2 py-0.5 text-[11px] font-bold"
                                        >{{ $totalProductos }}</span>
                                    </button>
                                </li>

                                @foreach ($categorias as $categoria)
                                    <li>
                                        <button
                                            type="button"
                                            @click="seleccionarCategoria('{{ $categoria->slug }}')"
                                            :class="categoriaActiva === '{{ $categoria->slug }}'
                                                ? 'bg-sage-500 text-white shadow-sm font-semibold'
                                                : 'text-sage-700 hover:bg-sage-50 hover:text-sage-900 font-medium'"
                                            class="w-full flex items-center justify-between gap-2 rounded-2xl px-3.5 py-2.5 text-left text-sm transition"
                                        >
                                            <span class="flex items-center gap-1.5 min-w-0">
                                                <span class="truncate">{{ $categoria->nombre }}</span>
                                                @if ($categoria->nota)
                                                    <span
                                                        :class="categoriaActiva === '{{ $categoria->slug }}' ? 'bg-cream-300 text-sage-900' : 'bg-terracotta-100 text-terracotta-700'"
                                                        class="shrink-0 rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none"
                                                    >
                                                        {{ $categoria->nota }}
                                                    </span>
                                                @endif
                                            </span>
                                            <span
                                                :class="categoriaActiva === '{{ $categoria->slug }}' ? 'bg-sage-700/70 text-cream-300' : 'bg-sage-100 text-sage-600'"
                                                class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold"
                                            >{{ $categoria->productos->count() }}</span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </nav>
                    </div>
                </aside>

                {{-- Columna derecha: Tarjetas de productos --}}
                <div class="flex-1 min-w-0 space-y-10">
                    {{-- Destacado de la casa (visible sin filtros activos) --}}
                    @if ($destacados->isNotEmpty())
                        <section x-show="categoriaActiva === 'todas' && busqueda.trim() === ''" x-transition.opacity>
                            <div class="mb-4 flex items-end justify-between gap-2">
                                <div>
                                    <span class="text-terracotta-500 font-semibold text-xs uppercase tracking-wider">Recomendado</span>
                                    <h2 class="font-serif text-2xl sm:text-3xl font-bold text-sage-900 mt-0.5">
                                        Destacado de la casa
                                    </h2>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($destacados as $producto)
                                    <x-producto-card :producto="$producto" :configuracion="$configuracion" />
                                @endforeach
                            </div>
                        </section>
                    @endif

                    {{-- Secciones por categoría en el orden exacto --}}
                    @foreach ($categorias as $categoria)
                        @if ($categoria->productos->isNotEmpty())
                            <section
                                id="cat-{{ $categoria->slug }}"
                                x-show="categoriaVisible('{{ $categoria->slug }}')"
                                class="scroll-mt-28"
                            >
                                <div class="mb-4 flex flex-wrap items-baseline gap-2.5 border-b border-sage-200/80 pb-2.5">
                                    <h2 class="font-serif text-2xl sm:text-3xl font-bold text-sage-900">
                                        {{ $categoria->nombre }}
                                    </h2>
                                    @if ($categoria->nota)
                                        <span class="rounded-full bg-terracotta-100 px-2.5 py-0.5 text-xs font-bold text-terracotta-700">
                                            {{ $categoria->nota }}
                                        </span>
                                    @endif
                                    <span class="ml-auto text-xs font-medium text-sage-500">
                                        {{ $categoria->productos->count() }} {{ $categoria->productos->count() === 1 ? 'producto' : 'productos' }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($categoria->productos as $producto)
                                        <div x-show="coincideProducto({{ $producto->id }})">
                                            <x-producto-card :producto="$producto" :configuracion="$configuracion" />
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endif
                    @endforeach

                    {{-- Estado vacío de búsqueda --}}
                    <div
                        x-show="!hayResultados"
                        x-cloak
                        class="text-center py-14 px-6 bg-cream-100 rounded-3xl border border-sage-200/70"
                    >
                        <h3 class="font-serif text-xl font-bold text-sage-900">No encontramos ese producto</h3>
                        <p class="text-sage-600 text-sm mt-1 mb-5">
                            No hay coincidencias para "<span class="font-semibold text-sage-900" x-text="busqueda"></span>". Probá limpiando los filtros.
                        </p>
                        <button
                            type="button"
                            @click="limpiarFiltros()"
                            class="bg-sage-500 hover:bg-sage-600 text-white px-5 py-2.5 rounded-full text-sm font-semibold shadow-sm transition"
                        >
                            Ver todo el catálogo
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </div>

    @push('modals')
        <x-producto-modal :configuracion="$configuracion" />
    @endpush
</x-layouts.app>
