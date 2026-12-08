<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Producto extends Model
{
    use HasFactory;

    protected $table = 'productos';

    protected $fillable = [
        'categoria_id',
        'nombre',
        'slug',
        'descripcion',
        'imagen',
        'disponible',
        'destacado',
        'orden',
    ];

    protected $casts = [
        'categoria_id' => 'integer',
        'disponible' => 'boolean',
        'destacado' => 'boolean',
        'orden' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Producto $producto): void {
            if (blank($producto->slug)) {
                $producto->slug = Str::slug($producto->nombre);
            }
        });
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function presentaciones(): HasMany
    {
        return $this->hasMany(Presentacion::class, 'producto_id')->orderBy('orden')->orderBy('id');
    }

    public function presentacionesDisponibles(): HasMany
    {
        return $this->presentaciones()->where('disponible', true);
    }

    public function pedidoItems(): HasMany
    {
        return $this->hasMany(PedidoItem::class, 'producto_id');
    }

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('disponible', true);
    }

    public function scopeDestacados(Builder $query): Builder
    {
        return $query->where('destacado', true);
    }

    public function scopeOrdenado(Builder $query): Builder
    {
        return $query->orderBy('orden')->orderBy('id');
    }

    public function scopeSinFoto(Builder $query): Builder
    {
        return $query->where(function (Builder $sub): void {
            $sub->whereNull('imagen')->orWhere('imagen', '');
        });
    }

    public function tieneFotoPropia(): bool
    {
        return filled($this->imagen);
    }

    /**
     * Indica si el producto puede agregarse al carrito (disponible y con al menos una presentación disponible).
     */
    public function estaDisponibleParaCompra(): bool
    {
        if (! $this->disponible) {
            return false;
        }

        if ($this->relationLoaded('presentaciones')) {
            return $this->presentaciones->contains(fn (Presentacion $p): bool => $p->disponible);
        }

        return $this->presentacionesDisponibles()->exists();
    }

    /**
     * Fallback de imagen: foto del producto -> imagen_respaldo de la categoría -> null (placeholder de marca).
     */
    public function urlImagen(int $size = 400): ?string
    {
        $propia = Categoria::resolverUrlImagenVariante($this->imagen, $size);

        if ($propia !== null) {
            return $propia;
        }

        return $this->categoria?->urlImagenRespaldo($size);
    }
}
