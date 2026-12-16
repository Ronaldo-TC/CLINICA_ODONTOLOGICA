<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MotivoConsulta extends Model
{
    use SoftDeletes;

    protected $table = 'motivos_consulta';

    protected $fillable = ['nombre', 'descripcion', 'habilitado'];

    protected $casts = [
        'habilitado' => 'boolean',
    ];
}
