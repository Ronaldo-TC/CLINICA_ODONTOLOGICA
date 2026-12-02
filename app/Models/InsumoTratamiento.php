<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InsumoTratamiento extends Model
{
    use SoftDeletes;

    protected $table = 'insumos_tratamiento';

    protected $fillable = ['nombre', 'descripcion', 'clinica_id'];

    public function clinica()
    {
        return $this->belongsTo(Clinica::class, 'clinica_id');
    }

    public function insumos()
    {
        return $this->hasMany(Insumo::class, 'insumo_tratamiento_id');
    }

    public function solicitados()
    {
        return $this->hasMany(InsumoSolicitado::class, 'insumo_tratamiento_id');
    }
}
