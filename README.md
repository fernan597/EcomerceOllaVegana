# La Olla Vegana by Ceci — Ecommerce-Catálogo con pedidos por WhatsApp

Prototipo funcional de ecommerce-catálogo mobile-first para **La Olla Vegana by Ceci** (`@laolla.vegana`), emprendimiento de comidas congeladas 100 % veganas. Los clientes arman su pedido en la web (sin login ni pagos online) y lo envían listo por WhatsApp a la vendedora; la dueña administra todo desde un panel simple en Filament 3.

---

## Stack técnico

- **Backend**: Laravel 12, PHP 8.2+ (desarrollado en PHP 8.3), SQLite en desarrollo / MySQL en producción sin cambios de código.
- **Panel de administración**: Filament 3.3 (`/admin`).
- **Frontend**: Blade + Alpine.js + Tailwind CSS v3 (compilado con Vite localmente; no requiere Node en producción).
- **Imágenes**: Intervention Image v3 (driver GD) con recorte 4:3 y generación automática de versiones WebP (`400px` miniatura y `900px` detalle).
- **Carrito**: Store global Alpine.js persistido en `localStorage` (líneas separadas por `producto + presentación`).
- **Sin dependencias pesadas**: no requiere Redis, colas con workers ni Node en el servidor.

---

## Instalación local (desarrollo)

### Requisitos
- PHP 8.2+ (recomendado 8.3) con extensiones: `curl`, `fileinfo`, `gd` (con soporte WebP), `intl`, `mbstring`, `openssl`, `pdo_sqlite`, `pdo_mysql`, `zip`.
- Composer 2.x.
- Node.js 20+ y npm (solo para compilar assets localmente).

### Pasos
```bash
# 1. Instalar dependencias PHP y frontend
composer install
npm install

# 2. Configurar entorno
cp .env.example .env
php artisan key:generate
```

Editá `.env` y configurá al menos:
```env
WHATSAPP_NUMBER=5492625514696
ADMIN_NAME="Ceci"
ADMIN_EMAIL="admin@laollavegana.com"
ADMIN_PASSWORD="tu-clave-segura"
```
> Si dejás `ADMIN_PASSWORD` vacío al ejecutar el seeder, se genera automáticamente una contraseña aleatoria segura y se muestra una sola vez en la consola.

```bash
# 3. Crear base SQLite, migrar y cargar el catálogo real (13 categorías, 48 productos, 71 presentaciones)
touch database/database.sqlite   # en PowerShell: New-Item database\database.sqlite -ItemType File
php artisan migrate --seed

# 4. Crear el enlace simbólico público para imágenes y logo
php artisan storage:link

# 5. Compilar assets
npm run build

# 6. Levantar servidor local
php artisan serve
```

- **Tienda pública**: `http://127.0.0.1:8000`
- **Panel de administración**: `http://127.0.0.1:8000/admin`
- **Página informativa**: `http://127.0.0.1:8000/como-comprar`

### Logo e imágenes
- Para usar tu logo real, copiá el archivo en `storage/app/public/logo.png` (o subilo desde `/admin/configuracion`). Mientras no exista, la web muestra automáticamente el emblema SVG de la olla.
- Las fotos de productos son opcionales. Orden de fallback en la web:
  1. Foto propia del producto (`-400.webp` en catálogo / `-900.webp` en detalle)
  2. `imagen_respaldo` de su categoría
  3. Placeholder con la identidad de marca
- En `/admin/productos` tenés la columna **"Foto"** (alerta ámbar *"Sin foto"*) y el filtro **"Sin foto"** para saber qué productos todavía necesitan imagen.

---

## Tests automatizados

Los tests usan SQLite en memoria (`:memory:` configurado en `phpunit.xml`), por lo que **nunca modifican** tu base de desarrollo `database/database.sqlite`.

```bash
php artisan test
```

Suites incluidas:
- `tests/Unit/WhatsAppMessageBuilderTest.php`: formato exacto del mensaje de WhatsApp (envío a coordinar con dirección, retiro, notas opcionales y URL codificada con `urlencode`).
- `tests/Feature/CrearPedidoTest.php`: recálculo obligatorio de precios desde BD (ignora manipulación del navegador), rechazo de productos/presentaciones agotados, validaciones de formulario, pedido mínimo, snapshots inmutables y privacidad de `/pedido/{codigo}`.
- `tests/Feature/CatalogoTest.php`: renderizado de catálogo, caché sin N+1, productos agotados, detalle `/producto/{slug}` con meta tags Open Graph y `/como-comprar`.
- `tests/Feature/PanelPedidosTest.php`: widgets del dashboard (pedidos de hoy y productos más pedidos), listado/detalle de pedidos, enlace *"Contactar por WhatsApp"* y protección por login.
- `tests/Feature/ActualizacionMasivaPreciosTest.php`: cálculo por porcentaje con redondeo a `$50`/`$100`, vista previa sin mutar BD, actualización por categoría o selección puntual, registro en `cambios_precio` e invalidación de caché.

---

## Guía de despliegue en hosting compartido (PHP 8.2/8.3 + SSH)

### 1. Preparar el build localmente
En tu computadora (el hosting compartido no necesita Node.js):
```bash
npm ci
npm run build
```
Verificá que exista la carpeta `public/build/` con `manifest.json` y los archivos `.css` y `.js`.

> **Nota si tu hosting tiene PHP 8.2 exacto**: el `composer.lock` local se generó con PHP 8.3. Si en el servidor `composer install` reclama PHP 8.3 por `league/csv` u `openspout`, agregá `"platform": { "php": "8.2.0" }` dentro de `"config"` en `composer.json` y corré `composer update` localmente antes de subir `composer.json` y `composer.lock`.

### 2. Subir archivos al servidor
Subí el proyecto vía Git o SFTP **excluyendo**:
- `node_modules/`
- `public/hot` (**muy importante**: si existe, borralo antes de subir; si no, la web busca `localhost:5173` y se ve sin estilos)
- `.env` (se crea uno propio de producción en el servidor)
- `database/database.sqlite`
- `storage/logs/*.log`

Asegurate de **sí subir**:
- `public/build/` (assets ya compilados — nota: está en `.gitignore`, así que si desplegás por Git subí esa carpeta por SFTP o quitala de `.gitignore`).
- `storage/app/public/` (tu `logo.png`, `banner-ceci.jpeg` y `carousel/slide-{1,2,3}.jpeg`).

---

## Guía específica para DonWeb (Panel Ferozo)

1. **Seleccionar PHP 8.3** en **Ferozo → Configuración de PHP** (recomendado; si tu plan solo permite 8.2, aplicá la nota de `platform` en `composer.json` antes de subir) y habilitar:
   - Extensiones: `gd`, `intl`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `zip`, `curl`.
   - Límites: `upload_max_filesize = 8M`, `post_max_size = 10M`, `memory_limit = 256M`.
2. **Crear base de datos MySQL** en **Ferozo → Bases de Datos MySQL**: anotá el nombre de BD, usuario y contraseña (el `DB_HOST` suele ser `localhost`).
3. **Activar SSL (Let's Encrypt)** en **Ferozo → Certificados SSL**. El proyecto ya tiene `trustProxies(at: '*')` en `bootstrap/app.php` para que Filament/Livewire funcionen sin error `403` detrás del proxy HTTPS de DonWeb.
4. **Ubicar los archivos de forma segura**:
   - **Si Ferozo te permite cambiar el DocumentRoot del dominio** (Dominios → apuntar a `/laollavegana/public`): subí todo el proyecto a `/laollavegana` y apuntá el dominio a `/laollavegana/public`.
   - **Si tu plan de DonWeb fija el dominio a `/public_html`**:
     1. Subí todo el proyecto **fuera** de `public_html` (por ejemplo en `/laollavegana`, al mismo nivel que `public_html`). Nunca dejes `.env` dentro de `public_html`.
     2. Copiá el contenido de `/laollavegana/public/` (incluyendo `.htaccess`, `index.php`, `build/`, `css/`, `js/`) dentro de `/public_html/`.
     3. Editá `/public_html/index.php` cambiando las 3 rutas relativas `../` por `../laollavegana/`:
        - `../laollavegana/storage/framework/maintenance.php`
        - `../laollavegana/vendor/autoload.php`
        - `../laollavegana/bootstrap/app.php`
     4. Creá el enlace simbólico `public_html/storage` → `../laollavegana/storage/app/public` (por SSH: `ln -s ../laollavegana/storage/app/public ~/public_html/storage`).
5. **Ejecutar por SSH** (o subir `vendor/` ya instalado con `composer install --no-dev --optimize-autoloader` si tu plan no incluye SSH):
   ```bash
   cd ~/laollavegana
   chmod -R 775 storage bootstrap/cache
   php artisan migrate --force
   php artisan db:seed --force
   php artisan optimize
   php artisan filament:optimize
   ```

### 3. Apuntar el dominio a `/public`
En el panel del hosting (cPanel / Plesk / DirectAdmin), configurá el **Document Root** del dominio apuntando directamente a la carpeta `/public` del proyecto (nunca a la raíz del repositorio, para no exponer `.env` ni `storage/`).

### 4. Configurar `.env` en producción
Creá `.env` a partir de `.env.example` con los datos reales del hosting:
```env
APP_NAME="La Olla Vegana by Ceci"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_TIMEZONE=America/Argentina/Buenos_Aires
APP_URL=https://tudominio.com

APP_LOCALE=es
APP_FALLBACK_LOCALE=es

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nombre_de_tu_bd
DB_USERNAME=usuario_mysql
DB_PASSWORD=clave_mysql

SESSION_DRIVER=database
CACHE_STORE=file
QUEUE_CONNECTION=sync

WHATSAPP_NUMBER=5492625514696
ADMIN_NAME="Ceci"
ADMIN_EMAIL="admin@tudominio.com"
ADMIN_PASSWORD="una-clave-fuerte-aqui"
```

### 5. Permisos y comandos por SSH
Conectate por SSH a la carpeta raíz del proyecto y ejecutá:
```bash
# Instalar dependencias PHP de producción
composer install --no-dev --optimize-autoloader

# Permisos de escritura para Laravel y Filament
chmod -R 775 storage bootstrap/cache

# Generar clave de aplicación (solo la primera vez)
php artisan key:generate --force

# Ejecutar migraciones en MySQL
php artisan migrate --force

# Cargar usuario admin, configuración inicial y catálogo real (solo la primera vez)
php artisan db:seed --force

# Crear enlace simbólico public/storage -> storage/app/public
php artisan storage:link

# Cachear configuración, rutas, vistas y componentes Filament
php artisan optimize
php artisan filament:optimize
```

### 6. Checklist post-despliegue
- Verificar en PHP Selector / `php.ini` del hosting:
  - `upload_max_filesize = 8M` y `post_max_size = 10M` (para aceptar fotos sacadas con celular de hasta 5 MB).
  - Extensión `gd` habilitada con soporte WebP (`php -r "var_dump(gd_info()['WebP Support']);"`).
- Subir `storage/app/public/logo.png` (o cargarlo desde `/admin/configuracion`).
- Confirmar el número real de WhatsApp en `/admin/configuracion` y hacer un pedido de prueba completo desde el celular.
- Borrar `ADMIN_PASSWORD` del `.env` de producción una vez creado el usuario administrador (y cambiar la clave si fue necesario).

---

## Decisiones de diseño y notas de alcance

- **Catálogo real**: *Bocha de jamón o queso (Kg / 1/2 kg)* se incluyó dentro de la categoría **Otros** para respetar exactamente el orden de las 13 categorías solicitadas. Los productos llevan nombres descriptivos completos (ej. *Milanesas de soja*, *Pizza común*) para que el carrito y el mensaje de WhatsApp sean claros sin ambigüedades.
- **Laravel 12**: se instaló Laravel 12 en lugar de Laravel 11 porque Composer bloqueó Laravel 11 por avisos de seguridad sin soporte; cumple el requisito *"Laravel 11 o superior"* y funciona con Filament 3.3.
- **Número de WhatsApp**: se toma desde `Configuración` en el panel (`/admin/configuracion`), inicializado en el seeder desde `WHATSAPP_NUMBER` en `.env` (que también actúa como fallback si el campo queda vacío).
- **Privacidad de confirmación**: `/pedido/{codigo}` usa códigos cortos no secuenciales (`OV-XXXX`) y solo muestra datos personales y el enlace directo de WhatsApp a la misma sesión de navegador que creó el pedido.
- **Alcance respetado**: sin pagos online, sin registro/login de clientes, sin cupones, sin stock numérico y sin cálculo de costo de envío.
