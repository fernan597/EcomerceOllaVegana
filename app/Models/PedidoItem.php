<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoItem extends Model
{
    use HasFactory;

    protected $table = 'pedido_items';

    protected $fillable = [
        'pedido_id',
        'producto_id',
        'presentacion_id',
        'nombre_producto_snapshot',
        'nombre_presentacion_snapshot',
        'precio_snapshot',
        'cantidad',
        'subtotal',
    ];

    protected $casts = [
        'pedido_id' => 'integer',
        'producto_id' => 'integer',
        'presentacion_id' => 'integer',
        'precio_snapshot' => 'integer',
        'cantidad' => 'integer',
        'subtotal' => 'integer',
    ];

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function presentacion(): BelongsTo
    {
        return $this->belongsTo(Presentacion::class, 'presentacion_id');
    }
}
