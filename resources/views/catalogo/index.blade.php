@php
    $indiceBusqueda = [];
    $ordenIds = [];
    $productosOrdenados = collect();
    $metaCategorias = [];
    $totalProductos = 0;

    foreach ($categorias as $cat) {
        $metaCategorias[$cat->slug] = [
            'nombre' => $cat->nombre,
            'nota' => $cat->nota,
        ];
        foreach ($cat->productos as $prod) {
            $totalProductos++;
            $ordenIds[] = $prod->id;
            $productosOrdenados->push($prod);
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
            'etiqueta' => '01 · Clásicos para tu freezer',
            'titulo' => 'Comida casera vegana,',
            'destacado' => 'lista en tu freezer.',
            'subtitulo' => 'Listas en 10 min del freezer al plato. Elegí tus favoritos y mandá tu pedido por WhatsApp.',
            'sello' => 'Listo en 10 min · Del freezer al plato',
            'cta_texto' => 'Armar mi pedido',
            'cta_url' => '#catalogo',
            'imagen' => $configuracion->carouselImagenUrl(1, 'https://images.unsplash.com/photo-1547592166-23ac45744acd?auto=format&fit=crop&w=1000&q=80'),
        ],
        [
            'etiqueta' => '02 · Por docena, 1/2 docena o kg',
            'titulo' => 'Resolvé toda tu semana',
            'destacado' => 'con sabor casero.',
            'subtitulo' => 'Elegí hamburguesas de legumbres, milanesas, bifes, nuggets y tofu en la presentación que mejor te rinda.',
            'sello' => 'Sin conservantes · Hecho en lotes chicos',
            'cta_texto' => 'Armar mi pedido',
            'cta_url' => '#catalogo',
            'imagen' => $configuracion->carouselImagenUrl(2, 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=1000&q=80'),
        ],
        [
            'etiqueta' => '03 · Parrillada, escabeches y humus',
            'titulo' => 'Hecho a mano,',
            'destacado' => '100% plant-based.',
            'subtitulo' => 'Parrillada completa para compartir, sándwiches de miga, escabeches de 350cc y humus de 250cc listos para tu mesa.',
            'sello' => '100% vegetal · Sabor artesanal',
            'cta_texto' => 'Armar mi pedido',
            'cta_url' => '#catalogo',
            'imagen' => $configuracion->carouselImagenUrl(3, 'https://images.unsplash.com/photo-1556910103-1c02745aae4d?auto=format&fit=crop&w=1000&q=80'),
        ],
    ];

    $instagramHref = $configuracion->instagramUrl();
@endphp

<x-layouts.app :configuracion="$configuracion">
    <div
        x-data="{
            busqueda: '',
            categoriaActiva: 'todas',
            porPagina: 12,
            paginaActual: 1,
            indice: @js($indiceBusqueda),
            ordenIds: @js($ordenIds),
            metaCategorias: @js($metaCategorias),
            init() {
                const catParam = new URLSearchParams(window.location.search).get('categoria');
                if (catParam && this.metaCategorias[catParam]) {
                    this.categoriaActiva = catParam;
                }
                this.$watch('busqueda', () => {
                    this.paginaActual = 1;
                });
            },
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
            get idsFiltrados() {
                return this.ordenIds.filter(id => this.coincideProducto(id));
            },
            get totalFiltrados() {
                return this.idsFiltrados.length;
            },
            get totalPaginas() {
                return Math.max(1, Math.ceil(this.totalFiltrados / this.porPagina));
            },
            get idsPaginaActual() {
                const inicio = (this.paginaActual - 1) * this.porPagina;
                return this.idsFiltrados.slice(inicio, inicio + this.porPagina);
            },
            get inicioRango() {
                return this.totalFiltrados === 0 ? 0 : ((this.paginaActual - 1) * this.porPagina) + 1;
            },
            get finRango() {
                return Math.min(this.paginaActual * this.porPagina, this.totalFiltrados);
            },
            get hayResultados() {
                return this.totalFiltrados > 0;
            },
            get tituloCatalogo() {
                if (this.categoriaActiva === 'todas') return 'Todos los productos';
                return this.metaCategorias[this.categoriaActiva]?.nombre || 'Catálogo';
            },
            get notaCategoriaActiva() {
                if (this.categoriaActiva === 'todas') return null;
                return this.metaCategorias[this.categoriaActiva]?.nota || null;
            },
            estaVisibleEnPagina(id) {
                return this.idsPaginaActual.includes(id);
            },
            scrollAlCatalogo() {
                this.$nextTick(() => {
                    const el = document.getElementById('catalogo');
                    if (el) {
                        const top = el.getBoundingClientRect().top + window.scrollY - 96;
                        window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
                    }
                });
            },
            irAPagina(pagina) {
                if (pagina < 1 || pagina > this.totalPaginas) return;
                this.paginaActual = pagina;
                this.scrollAlCatalogo();
            },
            seleccionarCategoria(slug) {
                this.categoriaActiva = slug;
                this.paginaActual = 1;
                this.scrollAlCatalogo();
            },
            limpiarFiltros() {
                this.busqueda = '';
                this.categoriaActiva = 'todas';
                this.paginaActual = 1;
            }
        }"
    >
        {{-- ==================== 1. HERO CAROUSEL EDITORIAL LUMINOSO ==================== --}}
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
            class="relative overflow-hidden bg-gradient-to-br from-cream-100 via-cream-50 to-sage-50"
            aria-label="Presentación de La Olla Vegana"
        >
            {{-- Detalles botánicos muy suaves en las esquinas --}}
            <svg class="pointer-events-none absolute -top-12 -left-12 h-56 w-56 text-sage-200/50" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <path d="M35,160 C25,85 80,28 165,30 C160,112 108,168 35,160 Z"/>
            </svg>
            <svg class="pointer-events-none absolute -bottom-10 -right-10 h-64 w-64 text-honey-200/45" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <path d="M165,40 C175,115 120,172 35,170 C40,88 92,32 165,40 Z"/>
            </svg>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-8 sm:pt-12 sm:pb-16">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-12 items-center">
                    {{-- Columna izquierda (en mobile va debajo de la foto compacta): texto editorial --}}
                    <div class="lg:col-span-6 space-y-3.5 sm:space-y-5">
                        <div class="inline-flex items-center gap-2 rounded-full bg-honey-100/90 border border-honey-200 px-3.5 py-1 text-xs font-bold text-sage-800 shadow-xs">
                            <span class="h-2 w-2 rounded-full bg-sage-500"></span>
                            <span x-text="slides[actual].etiqueta"></span>
                        </div>

                        <h1 class="font-serif text-2xl sm:text-5xl font-bold leading-[1.1] text-sage-900">
                            <span x-text="slides[actual].titulo"></span>
                            <span class="block text-terracotta-500 mt-0.5 sm:mt-1" x-text="slides[actual].destacado"></span>
                        </h1>

                        <p class="text-sm sm:text-base text-sage-700 leading-relaxed max-w-xl" x-text="slides[actual].subtitulo"></p>

                        <div class="flex flex-wrap items-center gap-2.5 sm:gap-3 pt-0.5">
                            <a
                                :href="slides[actual].cta_url"
                                class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-terracotta-500 hover:bg-terracotta-600 text-white px-5 sm:px-6 py-2.5 sm:py-3 text-sm sm:text-base font-semibold shadow-soft transition hover:-translate-y-0.5"
                            >
                                <span x-text="slides[actual].cta_texto"></span>
                                <span aria-hidden="true">→</span>
                            </a>
                            <a
                                href="{{ route('paginas.como-comprar') }}"
                                class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-cream-50 hover:bg-white border border-sage-300 text-sage-800 px-4 sm:px-5 py-2.5 sm:py-3 text-sm font-semibold shadow-xs transition"
                            >
                                Envíos y horarios
                            </a>
                        </div>

                        {{-- Accesos rápidos a rubros populares (una sola fila deslizable en mobile, targets >= 44px) --}}
                        <div class="pt-1 flex items-center gap-2 text-xs overflow-x-auto no-scrollbar -mx-4 px-4 sm:mx-0 sm:px-0 sm:flex-wrap">
                            <span class="shrink-0 font-semibold text-sage-700">Populares:</span>
                            @foreach (['empanadas' => 'Empanadas', 'pizzas' => 'Pizzas', 'milanesas' => 'Milanesas', 'parrillada' => 'Parrillada'] as $slugRapido => $labelRapido)
                                <button
                                    type="button"
                                    @click="seleccionarCategoria('{{ $slugRapido }}')"
                                    class="shrink-0 inline-flex min-h-[44px] items-center rounded-full bg-cream-50/90 hover:bg-sage-500 hover:text-white border border-cream-300 px-4 py-2 font-semibold text-sage-800 transition"
                                >
                                    {{ $labelRapido }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Columna derecha (en mobile aparece arriba para mostrar comida en la primera pantalla) --}}
                    <div class="lg:col-span-6 relative order-first lg:order-last">
                        <div class="relative aspect-[16/9] sm:aspect-[4/3] w-full overflow-hidden rounded-3xl sm:rounded-[2rem] border-4 border-cream-50 bg-sage-100 shadow-soft">
                            <template x-for="(slide, idx) in slides" :key="idx">
                                <div
                                    x-show="actual === idx"
                                    x-transition:enter="transition ease-out duration-500"
                                    x-transition:enter-start="opacity-0 scale-[1.03]"
                                    x-transition:enter-end="opacity-100 scale-100"
                                    x-transition:leave="transition ease-in duration-300"
                                    x-transition:leave-start="opacity-100"
                                    x-transition:leave-end="opacity-0"
                                    class="absolute inset-0"
                                >
                                    <img
                                        :src="slide.imagen"
                                        :alt="slide.titulo + ' ' + slide.destacado"
                                        class="h-full w-full object-cover"
                                        onerror="this.style.display='none'"
                                    />
                                    <div class="absolute inset-0 bg-gradient-to-t from-sage-900/60 via-sage-900/15 to-transparent"></div>
                                </div>
                            </template>

                            {{-- Sello flotante cálido --}}
                            <div class="absolute top-3 left-3 z-20 inline-flex items-center gap-2 rounded-full bg-cream-50/95 backdrop-blur-sm px-3 py-1 text-[11px] sm:text-xs font-bold text-sage-800 shadow-sm border border-cream-200">
                                <span class="h-2 w-2 rounded-full bg-honey-400"></span>
                                <span x-text="slides[actual].sello"></span>
                            </div>

                            {{-- Flechas del carousel (44px táctil) --}}
                            <button
                                type="button"
                                @click="anterior(); iniciarAutoplay()"
                                aria-label="Imagen anterior"
                                class="absolute left-2.5 top-1/2 -translate-y-1/2 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-cream-50/90 hover:bg-white text-sage-800 shadow-sm transition"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                                </svg>
                            </button>
                            <button
                                type="button"
                                @click="siguiente(); iniciarAutoplay()"
                                aria-label="Imagen siguiente"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-cream-50/90 hover:bg-white text-sage-800 shadow-sm transition"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                            </button>

                            {{-- Indicadores tipo píldora --}}
                            <div class="absolute bottom-3.5 inset-x-0 z-20 flex items-center justify-center gap-2">
                                <template x-for="(slide, idx) in slides" :key="'dot-' + idx">
                                    <button
                                        type="button"
                                        @click="irA(idx)"
                                        :aria-label="'Ir a diapositiva ' + (idx + 1)"
                                        :class="actual === idx ? 'w-7 bg-honey-300' : 'w-2.5 bg-cream-50/75 hover:bg-white'"
                                        class="h-2.5 rounded-full shadow-xs transition-all duration-300"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Onda orgánica separadora hacia los pasos --}}
            <div class="relative -mb-px leading-none text-cream-50" aria-hidden="true">
                <svg viewBox="0 0 1440 54" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-7 sm:h-10" preserveAspectRatio="none">
                    <path d="M0 24C240 56 480 0 720 26C960 52 1200 8 1440 30V54H0V24Z" fill="currentColor"/>
                </svg>
            </div>
        </section>

        {{-- ==================== 2. PASOS PARA COMPRAR (ABAJO DEL CAROUSEL) ==================== --}}
        <section id="como-funciona" class="bg-cream-50 border-b border-cream-200 py-8 sm:py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
                    <div>
                        <span class="inline-block font-sans text-xs font-bold uppercase tracking-wider text-terracotta-600">Simple y sin vueltas</span>
                        <h2 class="font-serif text-2xl font-bold text-sage-900">
                            ¿Cómo hacer tu pedido?
                        </h2>
                    </div>
                    <a href="{{ route('paginas.como-comprar') }}" class="text-xs font-bold text-sage-700 hover:text-terracotta-600 underline underline-offset-2 transition">
                        Ver horarios y zonas de envío →
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6 relative">
                    <div class="flex items-start gap-4 rounded-3xl bg-cream-100/75 p-5 border border-cream-200">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-sage-500 font-serif text-lg font-bold text-white shadow-xs">
                            1
                        </div>
                        <div>
                            <h3 class="font-serif text-base font-bold text-sage-900">Elegís tus favoritos</h3>
                            <p class="mt-1 text-xs sm:text-[13px] text-sage-700 leading-relaxed">
                                Recorré las categorías, seleccioná presentación y cantidad y sumalos a tu pedido.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 rounded-3xl bg-honey-50/80 p-5 border border-honey-200/80">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-honey-400 font-serif text-lg font-bold text-sage-900 shadow-xs">
                            2
                        </div>
                        <div>
                            <h3 class="font-serif text-base font-bold text-sage-900">Enviás por WhatsApp</h3>
                            <p class="mt-1 text-xs sm:text-[13px] text-sage-700 leading-relaxed">
                                Completás tus datos y se abre WhatsApp listo para coordinar envío o retiro con Ceci.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 rounded-3xl bg-terracotta-50/75 p-5 border border-terracotta-200/70">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-terracotta-500 font-serif text-lg font-bold text-white shadow-xs">
                            3
                        </div>
                        <div>
                            <h3 class="font-serif text-base font-bold text-sage-900">Calentás y disfrutás</h3>
                            <p class="mt-1 text-xs sm:text-[13px] text-sage-700 leading-relaxed">
                                Comida 100% vegana y casera lista en tu freezer para resolver cualquier comida.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ==================== 3. CATÁLOGO: CATEGORÍAS A LA IZQUIERDA + TARJETAS AL COSTADO ==================== --}}
        <section id="catalogo" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
            {{-- Barra móvil (< lg): buscador + chips horizontales sticky (top-20 alineado al header h-20) --}}
            <div class="lg:hidden sticky top-20 z-30 -mx-4 px-4 py-3 mb-6 bg-cream-100/95 backdrop-blur-md border-b border-cream-200 space-y-2.5">
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-sage-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input
                        type="search"
                        x-model.debounce.120ms="busqueda"
                        placeholder="Buscá empanadas, pizzas, milanesas..."
                        aria-label="Buscar productos"
                        class="w-full min-h-[44px] rounded-full border border-cream-300 bg-cream-50 py-2.5 pl-10 pr-10 text-sm text-sage-900 placeholder:text-sage-700 focus:border-sage-500 focus:ring-sage-500"
                    />
                    <button
                        type="button"
                        x-show="busqueda.length > 0"
                        x-cloak
                        @click="busqueda = ''"
                        class="absolute right-2 top-1/2 -translate-y-1/2 inline-flex h-9 w-9 items-center justify-center rounded-full text-sage-600"
                        aria-label="Limpiar búsqueda"
                    >✕</button>
                </div>

                <div
                    x-data="{
                        puedeIzq: false,
                        puedeDer: true,
                        actualizarFlechas() {
                            const el = this.$refs.catScroll;
                            if (!el) return;
                            this.puedeIzq = el.scrollLeft > 8;
                            this.puedeDer = (el.scrollLeft + el.clientWidth) < (el.scrollWidth - 8);
                        },
                        mover(delta) {
                            const el = this.$refs.catScroll;
                            if (!el) return;
                            el.scrollBy({ left: delta, behavior: 'smooth' });
                        }
                    }"
                    x-init="$nextTick(() => actualizarFlechas())"
                    @resize.window.debounce.150ms="actualizarFlechas()"
                    class="relative"
                >
                    <div
                        x-show="puedeIzq"
                        x-cloak
                        x-transition.opacity.duration.150ms
                        class="pointer-events-none absolute inset-y-0 left-0 z-10 flex items-center bg-gradient-to-r from-cream-100 via-cream-100/90 to-transparent pr-4"
                    >
                        <button
                            type="button"
                            @click="mover(-220)"
                            aria-label="Ver categorías anteriores"
                            class="pointer-events-auto flex h-9 w-9 items-center justify-center rounded-full border border-cream-300 bg-cream-50 text-sage-800 shadow-sm active:scale-95 transition"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                            </svg>
                        </button>
                    </div>

                    <div
                        x-ref="catScroll"
                        @scroll.passive="actualizarFlechas()"
                        class="no-scrollbar flex items-center gap-2 overflow-x-auto pb-0.5 scroll-smooth"
                    >
                        <button
                            type="button"
                            @click="seleccionarCategoria('todas')"
                            :class="categoriaActiva === 'todas'
                                ? 'bg-sage-500 text-white border-sage-500 shadow-sm'
                                : 'bg-cream-50 text-sage-800 border-cream-300'"
                            class="shrink-0 inline-flex min-h-[44px] items-center rounded-full border px-4 py-2 text-xs sm:text-sm font-semibold transition"
                        >
                            Todos
                        </button>

                        @foreach ($categorias as $categoria)
                            <button
                                type="button"
                                @click="seleccionarCategoria('{{ $categoria->slug }}')"
                                :class="categoriaActiva === '{{ $categoria->slug }}'
                                    ? 'bg-sage-500 text-white border-sage-500 shadow-sm'
                                    : 'bg-cream-50 text-sage-800 border-cream-300'"
                                class="shrink-0 inline-flex min-h-[44px] items-center gap-1.5 rounded-full border px-4 py-2 text-xs sm:text-sm font-semibold transition"
                            >
                                <span>{{ $categoria->nombre }}</span>
                                @if ($categoria->nota)
                                    <span
                                        :class="categoriaActiva === '{{ $categoria->slug }}' ? 'bg-honey-200 text-sage-900' : 'bg-honey-100 text-terracotta-700'"
                                        class="rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none"
                                    >
                                        {{ $categoria->nota }}
                                    </span>
                                @endif
                            </button>
                        @endforeach
                    </div>

                    <div
                        x-show="puedeDer"
                        x-transition.opacity.duration.150ms
                        class="pointer-events-none absolute inset-y-0 right-0 z-10 flex items-center bg-gradient-to-l from-cream-100 via-cream-100/90 to-transparent pl-4"
                    >
                        <button
                            type="button"
                            @click="mover(220)"
                            aria-label="Ver más categorías"
                            class="pointer-events-auto flex h-9 w-9 items-center justify-center rounded-full border border-cream-300 bg-cream-50 text-sage-800 shadow-sm active:scale-95 transition"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Layout principal Desktop: Sidebar vertical izquierda + Tarjetas a la derecha --}}
            <div class="lg:flex lg:items-start lg:gap-8">
                {{-- Sidebar izquierdo sticky (categorías una abajo de la otra) --}}
                <aside class="hidden lg:block w-64 xl:w-72 shrink-0 sticky top-24">
                    <div class="rounded-3xl border border-cream-200 bg-cream-50 p-5 shadow-card space-y-5">
                        {{-- Buscador --}}
                        <div>
                            <label for="buscador-catalogo" class="block text-xs font-bold uppercase tracking-wider text-sage-600 mb-2">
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
                                    class="w-full rounded-2xl border border-cream-300 bg-cream-100/60 py-2.5 pl-10 pr-8 text-sm text-sage-900 placeholder:text-sage-700 focus:border-sage-500 focus:bg-white focus:ring-sage-500 transition"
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

                        {{-- Lista vertical completa de las 13 categorías (sin recortar ni ocultar scroll) --}}
                        <nav aria-label="Categorías del catálogo">
                            <p class="text-xs font-bold uppercase tracking-wider text-sage-600 mb-2">
                                Categorías ({{ $categorias->count() }})
                            </p>
                            <ul class="space-y-0.5">
                                <li>
                                    <button
                                        type="button"
                                        @click="seleccionarCategoria('todas')"
                                        :class="categoriaActiva === 'todas'
                                            ? 'bg-sage-500 text-white shadow-sm font-semibold'
                                            : 'text-sage-800 hover:bg-sage-50 hover:text-sage-900 font-medium'"
                                        class="w-full flex items-center justify-between gap-2 rounded-xl px-3 py-1.5 text-left text-[13px] transition"
                                    >
                                        <span class="flex items-center gap-2">
                                            <span
                                                :class="categoriaActiva === 'todas' ? 'bg-honey-300' : 'bg-sage-300'"
                                                class="h-1.5 w-1.5 rounded-full"
                                            ></span>
                                            <span>Todos los productos</span>
                                        </span>
                                        <span
                                            :class="categoriaActiva === 'todas' ? 'bg-sage-700/60 text-honey-100' : 'bg-cream-100 text-sage-700'"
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
                                                : 'text-sage-800 hover:bg-sage-50 hover:text-sage-900 font-medium'"
                                            class="w-full flex items-center justify-between gap-2 rounded-xl px-3 py-1.5 text-left text-[13px] transition"
                                        >
                                            <span class="flex items-center gap-2 min-w-0">
                                                <span
                                                    :class="categoriaActiva === '{{ $categoria->slug }}' ? 'bg-honey-300' : 'bg-sage-300'"
                                                    class="h-1.5 w-1.5 shrink-0 rounded-full"
                                                ></span>
                                                <span class="truncate">{{ $categoria->nombre }}</span>
                                                @if ($categoria->nota)
                                                    <span
                                                        :class="categoriaActiva === '{{ $categoria->slug }}' ? 'bg-honey-200 text-sage-900' : 'bg-honey-100 text-terracotta-700'"
                                                        class="shrink-0 rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none"
                                                    >
                                                        {{ $categoria->nota }}
                                                    </span>
                                                @endif
                                            </span>
                                            <span
                                                :class="categoriaActiva === '{{ $categoria->slug }}' ? 'bg-sage-700/60 text-honey-100' : 'bg-cream-100 text-sage-700'"
                                                class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold"
                                            >{{ $categoria->productos->count() }}</span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </nav>
                    </div>
                </aside>

                {{-- Columna derecha: Destacado protagonista + Tarjetas por categoría --}}
                <div class="flex-1 min-w-0 space-y-10">
                    {{-- Destacados de la casa en carrusel horizontal compacto (sin scroll vertical eterno en mobile) --}}
                    @if ($destacados->isNotEmpty())
                        <section x-show="categoriaActiva === 'todas' && busqueda.trim() === '' && paginaActual === 1" x-transition.opacity class="space-y-3">
                            <div class="flex items-center justify-between gap-2.5">
                                <div class="flex items-baseline gap-2.5">
                                    <span class="rounded-full bg-honey-200 px-3 py-0.5 text-[11px] font-extrabold uppercase tracking-wider text-sage-900">
                                        ★ Destacados de la casa
                                    </span>
                                    <span class="hidden sm:inline text-xs font-medium text-sage-700">Deslizá para ver más</span>
                                </div>
                                <span class="text-[11px] font-semibold text-sage-600 sm:hidden">Deslizá →</span>
                            </div>

                            <div class="no-scrollbar flex gap-3.5 overflow-x-auto snap-x snap-mandatory pb-2 -mx-4 px-4 sm:mx-0 sm:px-0">
                                @foreach ($destacados as $destacado)
                                    @php
                                        $presDest = $destacado->presentaciones->first(fn ($p) => $p->disponible) ?? $destacado->presentaciones->first();
                                        $unidadDest = ($presDest && ! in_array(mb_strtolower($presDest->nombre), ['único', 'unico'], true))
                                            ? $presDest->nombre
                                            : null;
                                        $payloadDest = [
                                            'id' => $destacado->id,
                                            'nombre' => $destacado->nombre,
                                            'slug' => $destacado->slug,
                                            'url' => route('catalogo.show', $destacado->slug),
                                            'categoria' => $destacado->categoria?->nombre,
                                            'categoria_nota' => $destacado->categoria?->nota,
                                            'descripcion' => $destacado->descripcion,
                                            'disponible' => $destacado->disponible,
                                            'destacado' => $destacado->destacado,
                                            'imagen_400' => $destacado->urlImagen(400),
                                            'imagen_900' => $destacado->urlImagen(900),
                                            'presentaciones' => $destacado->presentaciones->map(fn ($p) => [
                                                'id' => $p->id,
                                                'nombre' => $p->nombre,
                                                'precio' => (int) $p->precio,
                                                'precio_formateado' => formato_ars($p->precio),
                                                'disponible' => (bool) $p->disponible,
                                            ])->values()->all(),
                                        ];
                                    @endphp
                                    <article
                                        x-data="{
                                            producto: @js($payloadDest),
                                            agregado: false,
                                            get maxCantidad() {
                                                return this.$store?.cart ? this.$store.cart.maxCantidad : 15;
                                            },
                                            get enCarritoActual() {
                                                @if ($presDest)
                                                    return this.$store?.cart ? this.$store.cart.cantidadDeItem({{ $destacado->id }}, {{ $presDest->id }}) : 0;
                                                @else
                                                    return 0;
                                                @endif
                                            },
                                            get sinCupo() {
                                                return this.enCarritoActual >= this.maxCantidad;
                                            },
                                            abrirDetalle() {
                                                this.$dispatch('olla:open-product', this.producto);
                                            },
                                            agregarDestacado() {
                                                @if ($presDest && $destacado->estaDisponibleParaCompra())
                                                    if (this.sinCupo) return;
                                                    const item = {
                                                        producto_id: {{ $destacado->id }},
                                                        presentacion_id: {{ $presDest->id }},
                                                        nombre_producto: @js($destacado->nombre),
                                                        nombre_presentacion: @js($presDest->nombre),
                                                        precio: {{ (int) $presDest->precio }},
                                                        cantidad: 1,
                                                        imagen: @js($destacado->urlImagen(400)),
                                                        slug: @js($destacado->slug),
                                                    };
                                                    let ok = true;
                                                    if (window.Alpine && Alpine.store('cart')) {
                                                        ok = Alpine.store('cart').agregar(item);
                                                    }
                                                    if (!ok) return;
                                                    this.agregado = true;
                                                    setTimeout(() => this.agregado = false, 1300);
                                                @endif
                                            }
                                        }"
                                        class="w-[78%] sm:w-[320px] lg:w-[340px] shrink-0 snap-start flex flex-col overflow-hidden rounded-3xl border border-honey-300/80 bg-gradient-to-br from-honey-50 via-cream-50 to-terracotta-50 shadow-card"
                                    >
                                        <a href="{{ route('catalogo.show', $destacado->slug) }}" @click.prevent="abrirDetalle()" class="block">
                                            <x-imagen-producto :producto="$destacado" :size="400" :configuracion="$configuracion" :mostrarBadgeDestacado="false" />
                                        </a>
                                        <div class="flex flex-1 flex-col justify-between gap-3 p-4">
                                            <div class="min-w-0">
                                                <span class="block font-sans text-[11px] font-bold uppercase tracking-wider text-terracotta-600">
                                                    Recomendación de Ceci
                                                </span>
                                                <a href="{{ route('catalogo.show', $destacado->slug) }}" @click.prevent="abrirDetalle()" class="mt-0.5 block font-serif text-lg sm:text-xl font-bold leading-snug text-sage-900 hover:text-terracotta-600 transition-colors line-clamp-2">
                                                    {{ $destacado->nombre }}
                                                </a>
                                                @if (filled($destacado->descripcion))
                                                    <p class="mt-1 text-xs leading-relaxed text-sage-700 line-clamp-2">
                                                        {{ $destacado->descripcion }}
                                                    </p>
                                                @endif
                                            </div>

                                            @if ($presDest)
                                                <div class="flex items-center justify-between gap-3 pt-2.5 border-t border-honey-200/80">
                                                    <div class="min-w-0">
                                                        <span class="block font-serif text-xl font-bold leading-none text-terracotta-600">
                                                            {{ formato_ars($presDest->precio) }}
                                                        </span>
                                                        @if ($unidadDest)
                                                            <span class="mt-0.5 block text-[11px] font-semibold text-sage-700 truncate">
                                                                x {{ $unidadDest }}
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <button
                                                        type="button"
                                                        @click="agregarDestacado()"
                                                        :disabled="sinCupo"
                                                        :class="sinCupo ? 'bg-sage-200 text-sage-600' : (agregado ? 'bg-emerald-700 text-white ring-2 ring-emerald-200' : 'bg-terracotta-500 hover:bg-terracotta-600 text-white')"
                                                        class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-full px-4 text-xs sm:text-sm font-semibold shadow-sm transition active:scale-95 disabled:cursor-not-allowed disabled:opacity-75"
                                                    >
                                                        <span x-show="!sinCupo && !agregado">+ Agregar</span>
                                                        <span x-show="!sinCupo && agregado" x-cloak>✓ Agregado</span>
                                                        <span x-show="sinCupo" x-cloak>Máximo</span>
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    {{-- Grilla paginada (12 productos por página: 2 columnas en mobile, 3 en xl) --}}
                    <section x-show="hayResultados" class="space-y-4 sm:space-y-5">
                        <div class="flex flex-wrap items-center gap-2.5 pb-2.5 border-b border-cream-300/80">
                            <span class="h-6 w-1.5 rounded-full bg-sage-500"></span>
                            <h2 class="font-serif text-2xl sm:text-3xl font-bold text-sage-900" x-text="tituloCatalogo">
                                Todos los productos
                            </h2>
                            <template x-if="notaCategoriaActiva">
                                <span
                                    class="rounded-full bg-honey-100 border border-honey-200 px-2.5 py-0.5 text-xs font-bold text-terracotta-700"
                                    x-text="notaCategoriaActiva"
                                ></span>
                            </template>
                            <span class="ml-auto text-xs font-semibold text-sage-700">
                                Mostrando <span x-text="inicioRango"></span>–<span x-text="finRango"></span> de <span x-text="totalFiltrados"></span>
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-3">
                            @foreach ($productosOrdenados as $producto)
                                <div x-show="estaVisibleEnPagina({{ $producto->id }})" class="flex">
                                    <x-producto-card :producto="$producto" :configuracion="$configuracion" class="w-full" />
                                </div>
                            @endforeach
                        </div>

                        {{-- Controles de paginación --}}
                        <nav
                            x-show="totalPaginas > 1"
                            x-cloak
                            aria-label="Paginación de productos"
                            class="pt-4 flex flex-wrap items-center justify-between gap-3 border-t border-cream-200"
                        >
                            <button
                                type="button"
                                @click="irAPagina(paginaActual - 1)"
                                :disabled="paginaActual <= 1"
                                class="inline-flex h-11 items-center gap-1.5 rounded-full border border-cream-300 bg-cream-50 hover:bg-white px-4 text-xs sm:text-sm font-semibold text-sage-800 shadow-xs transition disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <span aria-hidden="true">←</span>
                                <span>Anterior</span>
                            </button>

                            <span class="sm:hidden text-xs font-bold text-sage-700">
                                Pág. <span x-text="paginaActual"></span> de <span x-text="totalPaginas"></span>
                            </span>

                            <div class="hidden sm:flex items-center gap-1.5">
                                <template x-for="num in totalPaginas" :key="'pag-' + num">
                                    <button
                                        type="button"
                                        @click="irAPagina(num)"
                                        :aria-current="paginaActual === num ? 'page' : null"
                                        :class="paginaActual === num
                                            ? 'bg-sage-500 text-white border-sage-500 shadow-sm'
                                            : 'bg-cream-50 text-sage-800 border-cream-300 hover:bg-sage-50'"
                                        class="h-11 min-w-[44px] rounded-full border px-3 text-sm font-bold transition"
                                        x-text="num"
                                    ></button>
                                </template>
                            </div>

                            <button
                                type="button"
                                @click="irAPagina(paginaActual + 1)"
                                :disabled="paginaActual >= totalPaginas"
                                class="inline-flex h-11 items-center gap-1.5 rounded-full border border-cream-300 bg-cream-50 hover:bg-white px-4 text-xs sm:text-sm font-semibold text-sage-800 shadow-xs transition disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <span>Siguiente</span>
                                <span aria-hidden="true">→</span>
                            </button>
                        </nav>
                    </section>

                    {{-- Estado vacío de búsqueda --}}
                    <div
                        x-show="!hayResultados"
                        x-cloak
                        class="text-center py-14 px-6 bg-cream-50 rounded-3xl border border-cream-200 shadow-card"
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

        {{-- ==================== 4. BANNER FULL-WIDTH CON IMAGEN FIJA Y TEXTO ADENTRO ==================== --}}
        @php
            $diskPublic = \Illuminate\Support\Facades\Storage::disk('public');
            $bannerCeciUrl = 'https://images.unsplash.com/photo-1556910103-1c02745aae4d?auto=format&fit=crop&w=1600&q=80';
            foreach (['banner-ceci.webp', 'banner-ceci.jpg', 'banner-ceci.jpeg', 'banner-ceci.png'] as $candidato) {
                if ($diskPublic->exists($candidato)) {
                    $bannerCeciUrl = $diskPublic->url($candidato);
                    break;
                }
            }
        @endphp
        <section class="w-full bg-cream-200/55 border-t border-cream-300/60 mt-10 py-10 sm:py-14">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="relative overflow-hidden rounded-3xl border-4 border-cream-50 bg-sage-800 shadow-2xl aspect-[21/10] sm:aspect-[1512/672] flex items-end">
                    {{-- Imagen original contenida en recuadro sombreado (sin estirar de más) --}}
                    <img
                        src="{{ $bannerCeciUrl }}"
                        alt="Cocina artesanal de {{ $configuracion->nombre_negocio }}"
                        loading="lazy"
                        class="absolute inset-0 h-full w-full object-cover object-center"
                        onerror="this.style.display='none'"
                    />
                    {{-- Degradado reforzado en el borde inferior para garantizar legibilidad sobre fotos claras --}}
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-2/3 bg-gradient-to-t from-sage-900/85 via-sage-900/45 to-transparent"></div>

                    {{-- Texto mínimo alineado abajo --}}
                    <div class="relative z-10 w-full px-6 py-5 sm:px-8 sm:py-7">
                        <span class="font-script text-xl sm:text-2xl text-honey-200 drop-shadow">
                            By Ceci
                        </span>
                        <h2 class="font-serif text-xl sm:text-3xl font-bold text-white leading-tight drop-shadow">
                            Comida real, casera y 100% vegetal
                        </h2>
                    </div>
                </div>
            </div>
        </section>
    </div>

    @push('modals')
        <x-producto-modal :configuracion="$configuracion" />
    @endpush
</x-layouts.app>
