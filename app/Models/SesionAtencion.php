<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SesionAtencion extends Model
{
    use SoftDeletes;

    protected $table = 'sesiones_atencion';

    protected $fillable = [
        'historia_clinica_id',
        'tratamiento_realizado_id',
        'fecha',
        'descripcion',
        'diagnostico',
        'accion_clinica',
        'estudiante_id',
        'docente_id',
        'observacion_docente',
        'autorizado',
        'autorizado_por',
        'fecha_autorizacion',
    ];

    protected $casts = [
        'fecha' => 'date',
        'autorizado' => 'boolean',
        'fecha_autorizacion' => 'datetime',
    ];

    public function tratamientoRealizado(): BelongsTo
    {
        return $this->belongsTo(TratamientoRealizado::class, 'tratamiento_realizado_id');
    }

    public function historiaClinica(): BelongsTo
    {
        return $this->belongsTo(HistoriaClinica::class, 'historia_clinica_id');
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'estudiante_id');
    }

    public function docente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'docente_id');
    }

    public function autorizador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'autorizado_por');
    }
}
