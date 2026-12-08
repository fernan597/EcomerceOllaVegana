<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CambioPrecio extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'cambios_precio';

    protected $fillable = [
        'categoria_id',
        'porcentaje',
        'redondeo',
        'presentaciones_afectadas',
        'user_id',
        'created_at',
    ];

    protected $casts = [
        'categoria_id' => 'integer',
        'porcentaje' => 'float',
        'redondeo' => 'integer',
        'presentaciones_afectadas' => 'integer',
        'user_id' => 'integer',
        'created_at' => 'datetime',
    ];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
