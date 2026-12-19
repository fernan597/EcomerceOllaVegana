<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\ImageManager;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

class ImageService
{
    public const ANCHO_MINIATURA = 400;
    public const ALTO_MINIATURA = 300;
    public const ANCHO_DETALLE = 900;
    public const ALTO_DETALLE = 675;

    protected ?ImageManager $manager = null;

    public function __construct()
    {
        if (extension_loaded('gd')) {
            $this->manager = new ImageManager(new GdDriver());
        } elseif (extension_loaded('imagick')) {
            $this->manager = new ImageManager(new ImagickDriver());
        }
    }

    /**
     * Procesa un archivo subido desde Filament/HTTP, recorta a 4:3 y genera
     * versiones WebP de 400px (miniatura) y 900px (detalle) en el disco público.
     *
     * Si el hosting no puede decodificar el formato con GD/Imagick, guarda el
     * archivo original sin romper el guardado con error 500.
     *
     * Devuelve la ruta relativa guardada en el disco público.
     */
    public function guardarDesdeUploadedFile(TemporaryUploadedFile|UploadedFile $file, string $directorio): string
    {
        $realPath = $file->getRealPath();

        if (is_string($realPath) && $realPath !== '' && is_readable($realPath)) {
            $bytes = @file_get_contents($realPath);
        } else {
            $bytes = null;
        }

        if (! is_string($bytes) || $bytes === '') {
            try {
                $bytes = $file->get();
            } catch (Throwable) {
                $bytes = '';
            }
        }

        $extensionOriginal = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg'));

        return $this->procesarDesdeContenido($bytes, $directorio, $extensionOriginal);
    }

    /**
     * Procesa una imagen desde una ruta local y genera las variantes WebP 400px y 900px.
     */
    public function procesarDesdeRuta(string $rutaAbsoluta, string $directorio): string
    {
        $bytes = is_readable($rutaAbsoluta) ? (string) file_get_contents($rutaAbsoluta) : '';
        $extension = strtolower((string) pathinfo($rutaAbsoluta, PATHINFO_EXTENSION)) ?: 'jpg';

        return $this->procesarDesdeContenido($bytes, $directorio, $extension);
    }

    /**
     * Procesa los bytes de una imagen y genera variantes WebP (o JPEG si GD no tiene WebP),
     * cayendo al archivo original si el servidor no puede decodificarla.
     */
    protected function procesarDesdeContenido(string $bytes, string $directorio, string $extensionOriginal = 'jpg'): string
    {
        $directorioLimpio = trim($directorio, '/');
        $base = $directorioLimpio . '/' . Str::uuid()->toString();
        $disk = Storage::disk('public');

        if ($bytes !== '') {
            $manager = $this->resolverManagerParaContenido($bytes);

            if ($manager !== null) {
                try {
                    $soportaWebp = $this->soportaWebp($manager);
                    $ext = $soportaWebp ? 'webp' : 'jpg';
                    $rutaDetalle = $base . '-900.' . $ext;
                    $rutaMiniatura = $base . '-400.' . $ext;

                    $detalle = $manager->read($bytes)->cover(self::ANCHO_DETALLE, self::ALTO_DETALLE);
                    $miniatura = $manager->read($bytes)->cover(self::ANCHO_MINIATURA, self::ALTO_MINIATURA);

                    $disk->put(
                        $rutaDetalle,
                        (string) ($soportaWebp ? $detalle->toWebp(quality: 82) : $detalle->toJpeg(quality: 84))
                    );
                    $disk->put(
                        $rutaMiniatura,
                        (string) ($soportaWebp ? $miniatura->toWebp(quality: 80) : $miniatura->toJpeg(quality: 82))
                    );

                    return $rutaDetalle;
                } catch (Throwable $e) {
                    Log::warning('ImageService: no se pudo procesar con Intervention, se guarda el original.', [
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $extSegura = in_array($extensionOriginal, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
            ? $extensionOriginal
            : 'jpg';
        $rutaFallback = $base . '.' . $extSegura;
        $disk->put($rutaFallback, $bytes);

        return $rutaFallback;
    }

    protected function resolverManagerParaContenido(string $bytes): ?ImageManager
    {
        $candidatos = [];

        if ($this->manager !== null) {
            $candidatos[] = $this->manager;
        }

        if (extension_loaded('imagick') && (! $this->manager || ! ($this->manager->driver() instanceof ImagickDriver))) {
            $candidatos[] = new ImageManager(new ImagickDriver());
        }

        foreach ($candidatos as $candidato) {
            try {
                $candidato->read($bytes);

                return $candidato;
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    protected function soportaWebp(ImageManager $manager): bool
    {
        if ($manager->driver() instanceof GdDriver) {
            $info = function_exists('gd_info') ? gd_info() : [];

            return function_exists('imagewebp') && ! empty($info['WebP Support']);
        }

        return true;
    }

    /**
     * Elimina el archivo guardado y sus variantes WebP/JPG (-400 y -900) del disco público.
     */
    public function eliminarVariantes(?string $rutaRelativa): void
    {
        if (blank($rutaRelativa) || Str::startsWith($rutaRelativa, ['http://', 'https://'])) {
            return;
        }

        $disk = Storage::disk('public');
        $info = pathinfo($rutaRelativa);
        $dir = ($info['dirname'] ?? '.') !== '.' ? $info['dirname'] . '/' : '';
        $filename = preg_replace('/-(400|900)$/', '', $info['filename'] ?? '');

        $candidatos = array_unique([
            $rutaRelativa,
            $dir . $filename . '-400.webp',
            $dir . $filename . '-900.webp',
            $dir . $filename . '-400.jpg',
            $dir . $filename . '-900.jpg',
        ]);

        foreach ($candidatos as $archivo) {
            if ($disk->exists($archivo)) {
                $disk->delete($archivo);
            }
        }
    }
}
