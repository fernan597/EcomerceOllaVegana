const STORAGE_KEY = 'olla_vegana_cart_v1';
const MAX_CANTIDAD = 15;

export function formatoArs(monto) {
    const valor = Math.round(Number(monto) || 0);
    return '$' + valor.toLocaleString('es-AR');
}

export function registrarStoreCarrito(Alpine) {
    Alpine.store('cart', {
        maxCantidad: MAX_CANTIDAD,
        items: [],
        abierto: false,
        pedidoMinimo: null,
        toastVisible: false,
        toastMensaje: '',
        pulsando: false,
        _toastTimer: null,
        _pulsoTimer: null,

        init() {
            const cfg = window.__OLLA_CONFIG__ || {};
            this.pedidoMinimo = cfg.pedidoMinimo ? Number(cfg.pedidoMinimo) : null;
            this.cargar();

            window.addEventListener('olla:add-to-cart', (e) => {
                if (e.detail) {
                    this.agregar(e.detail);
                }
            });

            window.addEventListener('olla:open-cart', () => {
                this.abrirDrawer();
            });

            window.addEventListener('storage', (e) => {
                if (e.key === STORAGE_KEY) {
                    this.cargar();
                }
            });
        },

        cargar() {
            try {
                const raw = localStorage.getItem(STORAGE_KEY);
                if (!raw) {
                    this.items = [];
                    return;
                }
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) {
                    this.items = parsed
                        .filter((i) => i && i.producto_id && i.presentacion_id && Number(i.cantidad) > 0)
                        .map((i) => ({
                            key: `${i.producto_id}-${i.presentacion_id}`,
                            producto_id: Number(i.producto_id),
                            presentacion_id: Number(i.presentacion_id),
                            nombre_producto: String(i.nombre_producto || ''),
                            nombre_presentacion: String(i.nombre_presentacion || 'Único'),
                            precio: Math.round(Number(i.precio) || 0),
                            cantidad: Math.min(MAX_CANTIDAD, Math.max(1, Math.round(Number(i.cantidad) || 1))),
                            imagen: i.imagen || null,
                            slug: i.slug || '',
                        }));
                }
            } catch (err) {
                this.items = [];
            }
        },

        guardar() {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(this.items));
            } catch (err) {
                // Ignorar si localStorage no está disponible (modo privado estricto)
            }
        },

        agregar(item) {
            const productoId = Number(item.producto_id);
            const presentacionId = Number(item.presentacion_id);
            const cantidad = Math.min(MAX_CANTIDAD, Math.max(1, Math.round(Number(item.cantidad) || 1)));
            const key = `${productoId}-${presentacionId}`;

            const existente = this.items.find((i) => i.key === key);
            const enCarrito = existente ? existente.cantidad : 0;
            const espacioDisponible = Math.max(0, MAX_CANTIDAD - enCarrito);

            if (espacioDisponible <= 0) {
                this.mostrarToast(`Máximo ${MAX_CANTIDAD} unidades por producto`);
                return false;
            }

            const aAgregar = Math.min(espacioDisponible, cantidad);
            const topeAlcanzado = (enCarrito + cantidad) > MAX_CANTIDAD;

            if (existente) {
                existente.cantidad = enCarrito + aAgregar;
                existente.precio = Math.round(Number(item.precio) || existente.precio);
                if (item.imagen) existente.imagen = item.imagen;
            } else {
                this.items.push({
                    key,
                    producto_id: productoId,
                    presentacion_id: presentacionId,
                    nombre_producto: String(item.nombre_producto || ''),
                    nombre_presentacion: String(item.nombre_presentacion || 'Único'),
                    precio: Math.round(Number(item.precio) || 0),
                    cantidad: aAgregar,
                    imagen: item.imagen || null,
                    slug: item.slug || '',
                });
            }

            this.guardar();
            this.animarPulso();

            if (topeAlcanzado) {
                this.mostrarToast(`Agregaste ${aAgregar}x (máximo ${MAX_CANTIDAD} unidades por producto)`);
                return true;
            }

            const presTexto = item.nombre_presentacion && item.nombre_presentacion.toLowerCase() !== 'único' && item.nombre_presentacion.toLowerCase() !== 'unico'
                ? ` (${item.nombre_presentacion})`
                : '';
            this.mostrarToast(`Agregaste ${aAgregar}x ${item.nombre_producto}${presTexto}`);
            return true;
        },

        animarPulso() {
            this.pulsando = true;
            if (this._pulsoTimer) clearTimeout(this._pulsoTimer);
            this._pulsoTimer = setTimeout(() => {
                this.pulsando = false;
            }, 380);
        },

        cantidadDeProducto(productoId) {
            const id = Number(productoId);
            return this.items
                .filter((i) => i.producto_id === id)
                .reduce((acc, i) => acc + i.cantidad, 0);
        },

        cantidadDeItem(productoId, presentacionId) {
            const key = `${Number(productoId)}-${Number(presentacionId)}`;
            const item = this.items.find((i) => i.key === key);
            return item ? item.cantidad : 0;
        },

        disponibleParaAgregar(productoId, presentacionId) {
            return Math.max(0, MAX_CANTIDAD - this.cantidadDeItem(productoId, presentacionId));
        },

        llegoAlLimite(productoId, presentacionId) {
            return this.disponibleParaAgregar(productoId, presentacionId) <= 0;
        },

        incrementar(key) {
            const item = this.items.find((i) => i.key === key);
            if (!item) return;
            if (item.cantidad < MAX_CANTIDAD) {
                item.cantidad++;
                this.guardar();
            } else {
                this.mostrarToast(`Máximo ${MAX_CANTIDAD} unidades por producto`);
            }
        },

        decrementar(key) {
            const idx = this.items.findIndex((i) => i.key === key);
            if (idx === -1) return;
            if (this.items[idx].cantidad > 1) {
                this.items[idx].cantidad--;
            } else {
                this.items.splice(idx, 1);
            }
            this.guardar();
        },

        quitar(key) {
            this.items = this.items.filter((i) => i.key !== key);
            this.guardar();
        },

        vaciar() {
            this.items = [];
            this.guardar();
        },

        abrirDrawer() {
            this.abierto = true;
            document.body.classList.add('overflow-hidden');
        },

        cerrarDrawer() {
            this.abierto = false;
            document.body.classList.remove('overflow-hidden');
        },

        mostrarToast(mensaje) {
            this.toastMensaje = mensaje;
            this.toastVisible = true;
            if (this._toastTimer) clearTimeout(this._toastTimer);
            this._toastTimer = setTimeout(() => {
                this.toastVisible = false;
            }, 2400);
        },

        formato(monto) {
            return formatoArs(monto);
        },

        get totalUnidades() {
            return this.items.reduce((acc, i) => acc + i.cantidad, 0);
        },

        get subtotal() {
            return this.items.reduce((acc, i) => acc + (i.precio * i.cantidad), 0);
        },

        get subtotalFormateado() {
            return formatoArs(this.subtotal);
        },

        get tieneMinimo() {
            return this.pedidoMinimo !== null && this.pedidoMinimo > 0;
        },

        get faltaParaMinimo() {
            if (!this.tieneMinimo) return 0;
            return Math.max(0, this.pedidoMinimo - this.subtotal);
        },

        get cumpleMinimo() {
            if (!this.tieneMinimo) return true;
            return this.subtotal >= this.pedidoMinimo;
        },

        get porcentajeMinimo() {
            if (!this.tieneMinimo) return 100;
            return Math.min(100, Math.round((this.subtotal / this.pedidoMinimo) * 100));
        },

        get puedeContinuar() {
            return this.items.length > 0 && this.cumpleMinimo;
        },
    });
}
