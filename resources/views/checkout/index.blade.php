<x-layouts.app
    :configuracion="$configuracion"
    title="Finalizar pedido"
    description="Completá tus datos para enviar tu pedido por WhatsApp a {{ $configuracion->nombre_negocio }}."
>
    <div
        x-data="{
            nombre: @js(old('nombre_cliente', '')),
            telefono: @js(old('telefono', '')),
            tipoEntrega: @js(old('tipo_entrega', \App\Models\Pedido::ENTREGA_ENVIO)),
            direccion: @js(old('direccion', '')),
            fechaEntregaEstimada: @js(old('fecha_entrega_estimada', '')),
            fechaMinimaEntrega: @js($fechaMinimaEntrega),
            fechaMaximaEntrega: @js($fechaMaximaEntrega),
            fechaMinimaLegible: @js($fechaMinimaLegible),
            notas: @js(old('notas', '')),
            tieneDatosGuardados: false,
            resumenMobileAbierto: false,
            errorCliente: '',
            enviando: false,
            init() {
                try {
                    const saved = JSON.parse(localStorage.getItem('olla_vegana_cliente_v1') || 'null');
                    if (saved) {
                        this.tieneDatosGuardados = true;
                        if (!this.nombre && saved.nombre) this.nombre = saved.nombre;
                        if (!this.telefono && saved.telefono) this.telefono = saved.telefono;
                        if (!this.direccion && saved.direccion) this.direccion = saved.direccion;
                        if (!@js(old('tipo_entrega') !== null) && saved.tipoEntrega) this.tipoEntrega = saved.tipoEntrega;
                    }
                } catch (e) {}
            },
            olvidarDatosGuardados() {
                try { localStorage.removeItem('olla_vegana_cliente_v1'); } catch (e) {}
                this.nombre = '';
                this.telefono = '';
                this.direccion = '';
                this.tieneDatosGuardados = false;
            },
            mostrarError(mensaje, event) {
                this.errorCliente = mensaje;
                event.preventDefault();
                this.$nextTick(() => {
                    this.$refs.errorBox?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                });
            },
            validarYEnviar(event) {
                this.errorCliente = '';

                if (this.$store.cart.items.length === 0) {
                    this.mostrarError('Tu carrito está vacío. Agregá al menos un producto.', event);
                    return;
                }

                if (!this.$store.cart.cumpleMinimo) {
                    this.mostrarError('Todavía no alcanzaste el pedido mínimo de ' + this.$store.cart.formato(this.$store.cart.pedidoMinimo) + '.', event);
                    return;
                }

                if (this.nombre.trim().length < 2) {
                    this.mostrarError('Ingresá tu nombre para armar el pedido.', event);
                    return;
                }

                if (this.telefono.trim().length < 6) {
                    this.mostrarError('Ingresá un teléfono o WhatsApp válido.', event);
                    return;
                }

                if (this.tipoEntrega === 'envio' && this.direccion.trim().length < 3) {
                    this.mostrarError('Ingresá tu dirección o barrio para coordinar el envío.', event);
                    return;
                }

                if (this.fechaEntregaEstimada) {
                    if (this.fechaEntregaEstimada < this.fechaMinimaEntrega) {
                        this.mostrarError('La fecha estimada debe ser a partir del ' + this.fechaMinimaLegible + ' (mínimo {{ \App\Models\Pedido::DIAS_MINIMOS_ENTREGA }} días desde hoy).', event);
                        return;
                    }
                    if (this.fechaEntregaEstimada > this.fechaMaximaEntrega) {
                        this.mostrarError('La fecha estimada no puede superar los {{ \App\Models\Pedido::DIAS_MAXIMOS_ENTREGA }} días desde hoy.', event);
                        return;
                    }
                }

                try {
                    localStorage.setItem('olla_vegana_cliente_v1', JSON.stringify({
                        nombre: this.nombre.trim(),
                        telefono: this.telefono.trim(),
                        tipoEntrega: this.tipoEntrega,
                        direccion: this.direccion.trim(),
                    }));
                } catch (e) {}

                this.enviando = true;
            }
        }"
        class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12"
    >
        <a
            href="{{ route('catalogo.index') }}"
            class="inline-flex items-center gap-1.5 text-sm font-semibold text-sage-600 hover:text-terracotta-600 transition"
        >
            ← Seguir eligiendo productos
        </a>

        <div class="mt-4 mb-6">
            <span class="inline-block font-sans text-xs font-bold uppercase tracking-wider text-terracotta-600">Último paso</span>
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-sage-900">Completá tu pedido</h1>
            <p class="mt-1 text-sm text-sage-700">
                No pedimos pagos online: al confirmar se guarda tu pedido y se abre WhatsApp listo para enviárselo a Ceci.
            </p>
        </div>

        {{-- Carrito vacío --}}
        <div
            x-show="$store.cart.items.length === 0"
            x-cloak
            class="rounded-3xl border border-cream-200 bg-cream-50 p-8 sm:p-12 text-center shadow-card"
        >
            <h2 class="font-serif text-2xl font-bold text-sage-900">Tu pedido está vacío</h2>
            <p class="mt-2 text-sm text-sage-700 max-w-md mx-auto">
                Agregá tus congelados favoritos desde el catálogo antes de confirmar tu pedido.
            </p>
            <a
                href="{{ route('catalogo.index') }}"
                class="mt-6 inline-flex min-h-[44px] items-center rounded-full bg-terracotta-500 hover:bg-terracotta-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition"
            >
                Ir al catálogo
            </a>
        </div>

        {{-- Resumen colapsable en mobile (arriba del formulario) --}}
        <div
            x-show="$store.cart.items.length > 0"
            x-cloak
            class="lg:hidden mb-5 rounded-2xl border border-cream-300 bg-cream-50 shadow-card overflow-hidden"
        >
            <button
                type="button"
                @click="resumenMobileAbierto = !resumenMobileAbierto"
                :aria-expanded="resumenMobileAbierto.toString()"
                class="flex min-h-[52px] w-full items-center justify-between gap-3 px-4 py-3 text-left"
            >
                <div class="flex items-center gap-2 min-w-0">
                    <span class="inline-flex h-6 min-w-[24px] items-center justify-center rounded-full bg-honey-200 px-1.5 text-xs font-bold text-sage-900" x-text="$store.cart.totalUnidades">0</span>
                    <span class="text-sm font-bold text-sage-900 truncate">
                        <span x-text="resumenMobileAbierto ? 'Ocultar resumen' : 'Ver resumen de tu pedido'"></span>
                    </span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="font-serif text-lg font-bold text-terracotta-600" x-text="$store.cart.subtotalFormateado">$0</span>
                    <svg class="h-4 w-4 text-sage-700 transition-transform duration-200" :class="resumenMobileAbierto ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                    </svg>
                </div>
            </button>

            <div x-show="resumenMobileAbierto" x-cloak class="border-t border-cream-200 px-4 py-3 space-y-3">
                <ul class="divide-y divide-cream-200 text-sm">
                    <template x-for="item in $store.cart.items" :key="'mob-' + item.key">
                        <li class="py-2 flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-semibold text-sage-900 leading-snug">
                                    <span class="text-terracotta-600 font-bold" x-text="item.cantidad + 'x'"></span>
                                    <span x-text="item.nombre_producto"></span>
                                </p>
                                <p class="text-xs text-sage-600" x-text="item.nombre_presentacion"></p>
                            </div>
                            <span class="shrink-0 font-serif font-bold text-sage-900" x-text="$store.cart.formato(item.precio * item.cantidad)"></span>
                        </li>
                    </template>
                </ul>
                <div class="flex items-center justify-between pt-1 border-t border-cream-200">
                    <span class="text-xs text-sage-600">Envío a coordinar</span>
                    <button
                        type="button"
                        @click="$store.cart.abrirDrawer()"
                        class="inline-flex min-h-[36px] items-center text-xs font-bold text-terracotta-600 hover:underline"
                    >
                        Editar productos
                    </button>
                </div>
            </div>
        </div>

        {{-- Formulario + Resumen --}}
        <div
            x-show="$store.cart.items.length > 0"
            x-cloak
            class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start"
        >
            {{-- Formulario de datos --}}
            <form
                method="POST"
                action="{{ route('checkout.store') }}"
                @submit="validarYEnviar($event)"
                novalidate
                class="lg:col-span-7 rounded-3xl border border-cream-200 bg-cream-50 p-5 sm:p-8 shadow-soft space-y-5"
            >
                @csrf

                {{-- Errores de servidor --}}
                @if ($errors->any())
                    <div class="rounded-2xl border border-terracotta-400/50 bg-terracotta-50 p-4 text-sm text-terracotta-700 space-y-1">
                        <p class="font-bold">Revisá estos datos antes de continuar:</p>
                        <ul class="list-disc pl-5 space-y-0.5 text-xs sm:text-sm">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Aviso de datos recordados para clientes recurrentes --}}
                <div
                    x-show="tieneDatosGuardados"
                    x-cloak
                    class="flex items-center justify-between gap-2 rounded-2xl bg-sage-50 border border-sage-200 px-4 py-2.5 text-xs text-sage-800"
                >
                    <span>Recordamos tus datos del último pedido para agilizar tu compra.</span>
                    <button
                        type="button"
                        @click="olvidarDatosGuardados()"
                        class="shrink-0 font-bold text-terracotta-600 hover:underline"
                    >
                        Borrar
                    </button>
                </div>

                {{-- Error de validación en cliente --}}
                <div
                    x-ref="errorBox"
                    x-show="errorCliente !== ''"
                    x-cloak
                    role="alert"
                    class="rounded-2xl border border-terracotta-400/50 bg-terracotta-50 p-4 text-sm font-semibold text-terracotta-700"
                    x-text="errorCliente"
                ></div>

                {{-- Hidden inputs de ítems desde Alpine (el servidor recalcula precios reales) --}}
                <template x-for="(item, idx) in $store.cart.items" :key="item.key">
                    <div>
                        <input type="hidden" :name="`items[${idx}][producto_id]`" :value="item.producto_id">
                        <input type="hidden" :name="`items[${idx}][presentacion_id]`" :value="item.presentacion_id">
                        <input type="hidden" :name="`items[${idx}][cantidad]`" :value="item.cantidad">
                    </div>
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nombre_cliente" class="block text-xs font-semibold text-sage-800 mb-1.5">
                            Tu nombre *
                        </label>
                        <input
                            id="nombre_cliente"
                            name="nombre_cliente"
                            type="text"
                            autocomplete="name"
                            required
                            maxlength="120"
                            x-model="nombre"
                            placeholder="Ej: Martina López"
                            class="w-full min-h-[44px] rounded-xl border-cream-300 bg-white px-3.5 py-2.5 text-sm text-sage-900 placeholder:text-sage-600/80 focus:border-sage-500 focus:ring-sage-500"
                        />
                    </div>

                    <div>
                        <label for="telefono" class="block text-xs font-semibold text-sage-800 mb-1.5">
                            Tu WhatsApp / Teléfono *
                        </label>
                        <input
                            id="telefono"
                            name="telefono"
                            type="tel"
                            autocomplete="tel"
                            required
                            maxlength="40"
                            x-model="telefono"
                            placeholder="Ej: 2625 51-4696"
                            class="w-full min-h-[44px] rounded-xl border-cream-300 bg-white px-3.5 py-2.5 text-sm text-sage-900 placeholder:text-sage-600/80 focus:border-sage-500 focus:ring-sage-500"
                        />
                    </div>
                </div>

                {{-- Tipo de entrega --}}
                <div>
                    <span class="block text-xs font-semibold text-sage-800 mb-2">¿Cómo querés recibir tu pedido? *</span>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="cursor-pointer">
                            <input
                                type="radio"
                                name="tipo_entrega"
                                value="{{ \App\Models\Pedido::ENTREGA_ENVIO }}"
                                x-model="tipoEntrega"
                                class="peer sr-only"
                            />
                            <div class="rounded-2xl border border-sage-200 bg-cream-50/50 p-3.5 text-center transition peer-checked:border-sage-500 peer-checked:bg-sage-50 peer-checked:ring-1 peer-checked:ring-sage-500">
                                <p class="text-sm font-bold text-sage-900">Envío a coordinar</p>
                                <p class="mt-0.5 text-[11px] text-sage-600">Coordinamos zona y horario</p>
                            </div>
                        </label>

                        <label class="cursor-pointer">
                            <input
                                type="radio"
                                name="tipo_entrega"
                                value="{{ \App\Models\Pedido::ENTREGA_RETIRO }}"
                                x-model="tipoEntrega"
                                class="peer sr-only"
                            />
                            <div class="rounded-2xl border border-sage-200 bg-cream-50/50 p-3.5 text-center transition peer-checked:border-sage-500 peer-checked:bg-sage-50 peer-checked:ring-1 peer-checked:ring-sage-500">
                                <p class="text-sm font-bold text-sage-900">Retiro</p>
                                <p class="mt-0.5 text-[11px] text-sage-600">Sin costo de envío</p>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Dirección (solo si es envío) --}}
                <div x-show="tipoEntrega === '{{ \App\Models\Pedido::ENTREGA_ENVIO }}'" x-transition.opacity>
                    <label for="direccion" class="block text-xs font-semibold text-sage-800 mb-1.5">
                        Dirección o barrio *
                    </label>
                    <input
                        id="direccion"
                        name="direccion"
                        type="text"
                        autocomplete="street-address"
                        maxlength="255"
                        x-model="direccion"
                        :required="tipoEntrega === '{{ \App\Models\Pedido::ENTREGA_ENVIO }}'"
                        placeholder="Calle, altura, piso/timbre o referencias"
                        class="w-full min-h-[44px] rounded-xl border-cream-300 bg-white px-3.5 py-2.5 text-sm text-sage-900 placeholder:text-sage-600/80 focus:border-sage-500 focus:ring-sage-500"
                    />
                </div>

                {{-- Fecha estimada de entrega / retiro --}}
                <div>
                    <label for="fecha_entrega_estimada" class="block text-xs font-semibold text-sage-800 mb-1.5">
                        Fecha estimada de entrega o retiro (opcional)
                    </label>
                    <input
                        id="fecha_entrega_estimada"
                        name="fecha_entrega_estimada"
                        type="date"
                        min="{{ $fechaMinimaEntrega }}"
                        max="{{ $fechaMaximaEntrega }}"
                        x-model="fechaEntregaEstimada"
                        class="w-full min-h-[44px] rounded-xl border-cream-300 bg-white px-3.5 py-2.5 text-sm text-sage-900 focus:border-sage-500 focus:ring-sage-500"
                    />
                    <p class="mt-1.5 text-[11px] text-sage-600">
                        Disponible a partir del <strong class="text-sage-800">{{ $fechaMinimaLegible }}</strong> (mínimo {{ \App\Models\Pedido::DIAS_MINIMOS_ENTREGA }} días corridos desde hoy). Sujeta a confirmación por WhatsApp.
                    </p>
                </div>

                {{-- Notas --}}
                <div>
                    <label for="notas" class="block text-xs font-semibold text-sage-800 mb-1.5">
                        Notas o aclaraciones (opcional)
                    </label>
                    <textarea
                        id="notas"
                        name="notas"
                        rows="3"
                        maxlength="1000"
                        x-model="notas"
                        placeholder="Ej: Prefiero entrega por la tarde, sin cebolla, etc."
                        class="w-full rounded-xl border-cream-300 bg-white px-3.5 py-2.5 text-sm text-sage-900 placeholder:text-sage-600/80 focus:border-sage-500 focus:ring-sage-500"
                    ></textarea>
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        :disabled="enviando || !$store.cart.puedeContinuar"
                        class="w-full min-h-[48px] inline-flex items-center justify-center gap-2 rounded-full bg-terracotta-500 hover:bg-terracotta-600 disabled:bg-sage-300 disabled:cursor-not-allowed py-3.5 px-6 text-sm sm:text-base font-semibold text-white shadow-md transition active:scale-[0.99]"
                    >
                        <span x-show="!enviando">Confirmar y enviar por WhatsApp →</span>
                        <span x-show="enviando" x-cloak>Guardando tu pedido...</span>
                    </button>
                    <p class="mt-2.5 text-center text-[11px] text-sage-600">
                        Los precios finales se confirman automáticamente desde el catálogo actualizado.
                    </p>
                </div>
            </form>

            {{-- Resumen del pedido (Desktop lateral) --}}
            <aside class="hidden lg:block lg:col-span-5 rounded-3xl border border-cream-200 bg-cream-50 p-6 shadow-card space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-serif text-xl font-bold text-sage-900">Resumen de tu pedido</h2>
                    <button
                        type="button"
                        @click="$store.cart.abrirDrawer()"
                        class="text-xs font-semibold text-terracotta-600 hover:underline"
                    >
                        Editar
                    </button>
                </div>

                <ul class="divide-y divide-sage-200/70">
                    <template x-for="item in $store.cart.items" :key="item.key">
                        <li class="py-3 flex items-start justify-between gap-3 text-sm">
                            <div class="min-w-0">
                                <p class="font-semibold text-sage-900 leading-snug">
                                    <span class="text-terracotta-600 font-bold" x-text="item.cantidad + 'x'"></span>
                                    <span x-text="item.nombre_producto"></span>
                                </p>
                                <p class="text-xs text-sage-600" x-text="item.nombre_presentacion"></p>
                            </div>
                            <span class="shrink-0 font-serif font-bold text-sage-900" x-text="$store.cart.formato(item.precio * item.cantidad)"></span>
                        </li>
                    </template>
                </ul>

                {{-- Aviso pedido mínimo si falta --}}
                <template x-if="$store.cart.tieneMinimo && !$store.cart.cumpleMinimo">
                    <div class="rounded-2xl border border-terracotta-400/40 bg-terracotta-50 px-4 py-3 text-xs font-semibold text-terracotta-700">
                        Te faltan <span x-text="$store.cart.formato($store.cart.faltaParaMinimo)"></span> para alcanzar el pedido mínimo de <span x-text="$store.cart.formato($store.cart.pedidoMinimo)"></span>.
                    </div>
                </template>

                <div class="border-t border-sage-200 pt-4 space-y-1.5">
                    <div class="flex items-baseline justify-between">
                        <span class="text-sm font-semibold text-sage-700">Total productos</span>
                        <span class="font-serif text-2xl font-bold text-terracotta-600" x-text="$store.cart.subtotalFormateado">$0</span>
                    </div>
                    <p class="text-xs text-sage-600">
                        <strong>Envío a coordinar</strong> — no incluido en el total.
                    </p>
                </div>
            </aside>
        </div>
    </div>
</x-layouts.app>
