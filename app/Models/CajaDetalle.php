<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CajaDetalle extends Model
{
    use SoftDeletes;

    protected $table = 'caja_detalles';

    protected $fillable = [
        'caja_id',
        'tratamiento_realizado_id',
        'solicitud_radiologica_id',
        'clinica_id',
        'concepto',
        'cantidad',
        'precio_unitario',
        'monto',
        'pagado',
        'fecha',
    ];

    protected $casts = [
        'cantidad' => 'decimal:2',
        'precio_unitario' => 'decimal:2',
        'monto' => 'decimal:2',
        'pagado' => 'decimal:2',
        'fecha' => 'date',
    ];

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'caja_id');
    }

    public function tratamientoRealizado(): BelongsTo
    {
        return $this->belongsTo(TratamientoRealizado::class, 'tratamiento_realizado_id');
    }

    public function solicitudRadiologica(): BelongsTo
    {
        return $this->belongsTo(SolicitudRadiologica::class, 'solicitud_radiologica_id');
    }

    public function clinica(): BelongsTo
    {
        return $this->belongsTo(Clinica::class, 'clinica_id');
    }
}
