<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Radiologia extends Model
{
    use SoftDeletes;

    public const REALIZADA = 'realizado';

    public const COMPLETADA = 'completado';

    protected $table = 'radiologias';

    protected $fillable = [
        'descripcion',
        'observacion',
        'estado',
        'usuario_id',
        'caja_id',
        'clinica_id',
        'paciente_id',
        'remision_id',
        'archivo_ruta',
        'fecha_toma',
        'solicitud_radiologica_id',
    ];

    protected $casts = [
        'fecha_toma' => 'datetime',
    ];

    /* ============================================================
       RELACIONES
       ============================================================ */

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'caja_id');
    }

    public function clinica(): BelongsTo
    {
        return $this->belongsTo(Clinica::class, 'clinica_id');
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class, 'paciente_id');
    }

    public function remision(): BelongsTo
    {
        return $this->belongsTo(Remision::class, 'remision_id');
    }

    public function archivos(): HasMany
    {
        return $this->hasMany(Archivo::class, 'radiologia_id');
    }

    public function solicitudRadiologica(): BelongsTo
    {
        return $this->belongsTo(SolicitudRadiologica::class, 'solicitud_radiologica_id');
    }
}
