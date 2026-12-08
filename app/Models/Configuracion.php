<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Configuracion extends Model
{
    use HasFactory;

    public const CACHE_KEY = 'olla_vegana_configuracion_actual';

    protected $table = 'configuraciones';

    protected $fillable = [
        'nombre_negocio',
        'whatsapp',
        'instagram',
        'mensaje_bienvenida',
        'horarios',
        'texto_zona_envio',
        'texto_como_comprar',
        'pedido_minimo',
        'logo',
    ];

    protected $casts = [
        'pedido_minimo' => 'integer',
    ];

    /**
     * Devuelve la configuración única del negocio (cacheada), con valores seguros por defecto.
     */
    public static function actual(): self
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): self {
            return self::query()->first() ?? new self([
                'nombre_negocio' => config('app.name', 'La Olla Vegana by Ceci'),
                'whatsapp' => (string) config('services.whatsapp.number', ''),
                'instagram' => '@laolla.vegana',
            ]);
        });
    }

    public static function limpiarCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Prioriza el WhatsApp configurado en el panel y cae al WHATSAPP_NUMBER de .env si está vacío.
     */
    public function whatsappEfectivo(): string
    {
        $desdePanel = limpiar_telefono_whatsapp($this->whatsapp);

        if ($desdePanel !== '') {
            return $desdePanel;
        }

        return limpiar_telefono_whatsapp((string) config('services.whatsapp.number', ''));
    }

    /**
     * URL del perfil de Instagram sin el @ inicial.
     */
    public function instagramUrl(): ?string
    {
        $handle = ltrim(trim((string) $this->instagram), '@');

        if ($handle === '') {
            return null;
        }

        return 'https://www.instagram.com/' . $handle . '/';
    }

    /**
     * Busca el logo configurado o storage/app/public/logo.png. Devuelve null si falta para usar fallback SVG.
     */
    public function logoUrl(): ?string
    {
        $disk = Storage::disk('public');

        if (filled($this->logo) && $disk->exists($this->logo)) {
            return $disk->url($this->logo);
        }

        if ($disk->exists('logo.png')) {
            return $disk->url('logo.png');
        }

        return null;
    }
}
