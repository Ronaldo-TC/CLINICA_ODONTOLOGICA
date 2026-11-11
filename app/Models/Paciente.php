<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Paciente extends Model
{
    use SoftDeletes;

    public const CAMPOS_CONTACTO = ['telefono', 'estado_civil', 'escuela', 'ocupacion', 'direccion', 'emergencia'];

    protected $table = 'pacientes';

    protected $fillable = [
        'ci',
        'nombre',
        'apellido_paterno',
        'apellido_materno',
        'genero',
        'fecha_nacimiento',
        ...self::CAMPOS_CONTACTO,
    ];

    protected $hidden = [
        'telefono_emergencia',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
    ];

    /* ============================================================
       RELACIONES
       ============================================================ */

    public function admisiones()
    {
        return $this->hasMany(Admision::class, 'paciente_id');
    }

    public function historiasClinicas()
    {
        return $this->hasMany(HistoriaClinica::class, 'paciente_id');
    }

    public function remisiones()
    {
        return $this->hasMany(Remision::class, 'paciente_id');
    }

    public function radiologias()
    {
        return $this->hasMany(Radiologia::class, 'paciente_id');
    }

    public function solicitudesRadiologicas(): HasMany
    {
        return $this->hasMany(SolicitudRadiologica::class, 'paciente_id');
    }

    public function ultimaSolicitudRadiologicaDirecta(): HasOne
    {
        return $this->hasOne(SolicitudRadiologica::class, 'paciente_id')
            ->whereNull('historia_clinica_id')
            ->latestOfMany();
    }

    /* ============================================================
       ACCESSORS
       ============================================================ */

    public function getNombreCompletoAttribute(): string
    {
        $partes = array_filter([
            $this->nombre,
            $this->apellido_paterno,
            $this->apellido_materno,
        ]);

        return implode(' ', $partes);
    }

    public function getEdadAttribute(): ?int
    {
        return $this->fecha_nacimiento?->age;
    }

    public function getInicialesAttribute(): string
    {
        $n = mb_substr($this->nombre ?? '', 0, 1);
        $a = mb_substr($this->apellido_paterno ?? '', 0, 1);

        return mb_strtoupper($n.$a);
    }
}
