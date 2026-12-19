<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Pedido extends Model
{
    use HasFactory;

    public const ESTADO_NUEVO = 'nuevo';
    public const ESTADO_CONFIRMADO = 'confirmado';
    public const ESTADO_ENTREGADO = 'entregado';
    public const ESTADO_CANCELADO = 'cancelado';

    public const ESTADOS = [
        self::ESTADO_NUEVO => 'Nuevo',
        self::ESTADO_CONFIRMADO => 'Confirmado',
        self::ESTADO_ENTREGADO => 'Entregado',
        self::ESTADO_CANCELADO => 'Cancelado',
    ];

    public const ENTREGA_RETIRO = 'retiro';
    public const ENTREGA_ENVIO = 'envio';

    public const TIPOS_ENTREGA = [
        self::ENTREGA_ENVIO => 'Envío a coordinar',
        self::ENTREGA_RETIRO => 'Retiro',
    ];

    public const DIAS_MINIMOS_ENTREGA = 3;
    public const DIAS_MAXIMOS_ENTREGA = 60;
    public const ZONA_HORARIA_NEGOCIO = 'America/Argentina/Buenos_Aires';

    protected $table = 'pedidos';

    protected $fillable = [
        'codigo',
        'nombre_cliente',
        'telefono',
        'direccion',
        'tipo_entrega',
        'fecha_entrega_estimada',
        'notas',
        'total',
        'estado',
    ];

    protected $casts = [
        'total' => 'integer',
        'fecha_entrega_estimada' => 'date',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class, 'pedido_id');
    }

    public function getTotalFormateadoAttribute(): string
    {
        return formato_ars($this->total);
    }

    public function getEtiquetaEstadoAttribute(): string
    {
        return self::ESTADOS[$this->estado] ?? ucfirst((string) $this->estado);
    }

    public function getEtiquetaEntregaAttribute(): string
    {
        return self::TIPOS_ENTREGA[$this->tipo_entrega] ?? ucfirst((string) $this->tipo_entrega);
    }

    public static function fechaMinimaEntrega(): Carbon
    {
        return Carbon::now(self::ZONA_HORARIA_NEGOCIO)
            ->startOfDay()
            ->addDays(self::DIAS_MINIMOS_ENTREGA);
    }

    public static function fechaMaximaEntrega(): Carbon
    {
        return Carbon::now(self::ZONA_HORARIA_NEGOCIO)
            ->startOfDay()
            ->addDays(self::DIAS_MAXIMOS_ENTREGA);
    }

    /**
     * Genera un código corto, legible y no secuencial (ej: OV-7K4M).
     */
    public static function generarCodigoUnico(): string
    {
        $alfabeto = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $sufijo = '';
            for ($i = 0; $i < 4; $i++) {
                $sufijo .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
            }
            $codigo = 'OV-' . $sufijo;
        } while (self::where('codigo', $codigo)->exists());

        return $codigo;
    }
}
