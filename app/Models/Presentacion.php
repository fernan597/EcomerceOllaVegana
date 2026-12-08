<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Presentacion extends Model
{
    use HasFactory;

    protected $table = 'presentaciones';

    protected $fillable = [
        'producto_id',
        'nombre',
        'precio',
        'disponible',
        'orden',
    ];

    protected $casts = [
        'producto_id' => 'integer',
        'precio' => 'integer',
        'disponible' => 'boolean',
        'orden' => 'integer',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function pedidoItems(): HasMany
    {
        return $this->hasMany(PedidoItem::class, 'presentacion_id');
    }

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('disponible', true);
    }

    public function scopeOrdenado(Builder $query): Builder
    {
        return $query->orderBy('orden')->orderBy('id');
    }

    public function getPrecioFormateadoAttribute(): string
    {
        return formato_ars($this->precio);
    }
}
