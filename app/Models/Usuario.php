<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Symfony\Component\HttpFoundation\IpUtils;

class Usuario extends Authenticatable
{
    use HasApiTokens, HasRoles, Notifiable, SoftDeletes;

    protected $table = 'usuarios';

    protected $primaryKey = 'id';

    protected $guard_name = 'web'; // Para Spatie

    protected $fillable = [
        'ci',
        'nombre_usuario',
        'nombre_completo',
        'descripcion',
        'tipo',
        'habilitado',
        'permitir_login',
        'multilogin',
        'contrasena',
        'info',
        'foto',
    ];

    protected $hidden = [
        'contrasena',
        'email',
        'email_verified_at',
        'sesion',
        'sesion_extra',
        'remember_token',
    ];

    public function allowsLoginFromIp(string $ip): bool
    {
        $configuredIps = trim($this->ip_permitida ?? '');

        if ($configuredIps === '') {
            return true;
        }

        $allowedIps = preg_split('/[\s,]+/', $configuredIps, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($allowedIps as $allowedIp) {
            $range = explode('/', $allowedIp, 2);
            $address = $range[0];

            if (filter_var($address, FILTER_VALIDATE_IP) === false) {
                continue;
            }

            if (isset($range[1])) {
                $maximumPrefixLength = str_contains($address, ':') ? 128 : 32;

                if (! ctype_digit($range[1]) || (int) $range[1] > $maximumPrefixLength) {
                    continue;
                }
            }

            if (IpUtils::checkIp($ip, $allowedIp)) {
                return true;
            }
        }

        return false;
    }

    protected function casts(): array
    {
        return [
            'habilitado' => 'boolean',
            'permitir_login' => 'boolean',
            'multilogin' => 'boolean',
            'email_verified_at' => 'datetime',
            'ultimo_login' => 'datetime',
            'ultimo_logout' => 'datetime',
            'contrasena' => 'hashed',
        ];
    }

    // Auth usa columna contrasena, no password
    public function getAuthPasswordName(): string
    {
        return 'contrasena';
    }

    public function getAuthPassword(): string
    {
        return $this->contrasena;
    }

    // Accessor nuevo Laravel 10+
    protected function initials(): Attribute
    {
        return Attribute::make(
            get: function () {
                $parts = preg_split('/\s+/', trim($this->nombre_completo ?? ''));
                if (empty($parts[0])) {
                    return 'US';
                }
                $first = mb_substr($parts[0], 0, 1);
                $last = mb_substr($parts[count($parts) - 1] ?? '', 0, 1);

                return mb_strtoupper($first.$last);
            }
        );
    }

    // Scopes útiles para tu clínica
    public function scopeHabilitados($query)
    {
        return $query->where('habilitado', true)->where('permitir_login', true);
    }

    public function especialidades()
    {
        return $this->belongsToMany(
            Clinica::class, // o Especialidad::class si tienes ese modelo
            'especialidades',
            'usuario_id',
            'clinica_id'
        )->withPivot(['habilitado', 'rotacion', 'responsable_admision', 'fecha_inicio'])
            ->withTimestamps();
    }
}
