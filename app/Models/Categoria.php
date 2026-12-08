<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Categoria extends Model
{
    use HasFactory;

    protected $table = 'categorias';

    protected $fillable = [
        'nombre',
        'slug',
        'orden',
        'activa',
        'imagen_respaldo',
        'nota',
    ];

    protected $casts = [
        'orden' => 'integer',
        'activa' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Categoria $categoria): void {
            if (blank($categoria->slug)) {
                $categoria->slug = Str::slug($categoria->nombre);
            }
        });
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'categoria_id')->orderBy('orden')->orderBy('id');
    }

    public function cambiosPrecio(): HasMany
    {
        return $this->hasMany(CambioPrecio::class, 'categoria_id');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }

    public function scopeOrdenado(Builder $query): Builder
    {
        return $query->orderBy('orden')->orderBy('id');
    }

    /**
     * Resuelve la URL pública de la imagen de respaldo en el tamaño pedido (400 o 900).
     */
    public function urlImagenRespaldo(int $size = 400): ?string
    {
        return self::resolverUrlImagenVariante($this->imagen_respaldo, $size);
    }

    /**
     * Busca primero la variante WebP solicitada (-400.webp / -900.webp) y cae al archivo guardado.
     */
    public static function resolverUrlImagenVariante(?string $path, int $size = 400): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $disk = Storage::disk('public');
        $info = pathinfo($path);
        $dir = ($info['dirname'] ?? '.') !== '.' ? $info['dirname'] . '/' : '';
        $filename = preg_replace('/-(400|900)$/', '', $info['filename'] ?? '');
        $variante = $dir . $filename . '-' . $size . '.webp';

        if ($disk->exists($variante)) {
            return $disk->url($variante);
        }

        if ($disk->exists($path)) {
            return $disk->url($path);
        }

        return null;
    }
}
