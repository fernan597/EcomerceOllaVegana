<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ImageService
{
    public const ANCHO_MINIATURA = 400;
    public const ALTO_MINIATURA = 300;
    public const ANCHO_DETALLE = 900;
    public const ALTO_DETALLE = 675;

    protected ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver());
    }

    /**
     * Procesa un archivo subido desde Filament/HTTP, recorta a 4:3 y genera
     * versiones WebP de 400px (miniatura) y 900px (detalle) en el disco público.
     *
     * Devuelve la ruta relativa de la versión de detalle ({dir}/{uuid}-900.webp).
     */
    public function guardarDesdeUploadedFile(TemporaryUploadedFile|UploadedFile $file, string $directorio): string
    {
        return $this->procesarDesdeRuta($file->getRealPath(), $directorio);
    }

    /**
     * Procesa una imagen desde una ruta local y genera las variantes WebP 400px y 900px.
     */
    public function procesarDesdeRuta(string $rutaAbsoluta, string $directorio): string
    {
        $directorioLimpio = trim($directorio, '/');
        $base = $directorioLimpio . '/' . Str::uuid()->toString();
        $rutaDetalle = $base . '-900.webp';
        $rutaMiniatura = $base . '-400.webp';

        $disk = Storage::disk('public');

        $imagenDetalle = $this->manager->read($rutaAbsoluta)
            ->cover(self::ANCHO_DETALLE, self::ALTO_DETALLE)
            ->toWebp(quality: 82);

        $disk->put($rutaDetalle, (string) $imagenDetalle);

        $imagenMiniatura = $this->manager->read($rutaAbsoluta)
            ->cover(self::ANCHO_MINIATURA, self::ALTO_MINIATURA)
            ->toWebp(quality: 80);

        $disk->put($rutaMiniatura, (string) $imagenMiniatura);

        return $rutaDetalle;
    }

    /**
     * Elimina el archivo guardado y sus variantes WebP (-400.webp y -900.webp) del disco público.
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
        ]);

        foreach ($candidatos as $archivo) {
            if ($disk->exists($archivo)) {
                $disk->delete($archivo);
            }
        }
    }
}
