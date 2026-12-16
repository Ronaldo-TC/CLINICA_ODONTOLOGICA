<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Correlativo
{
    public function siguiente(string $clave, int $valorMinimo = 0): int
    {
        return DB::transaction(function () use ($clave, $valorMinimo): int {
            DB::table('correlativos')->insertOrIgnore([
                'clave' => $clave,
                'valor' => max(0, $valorMinimo),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $valorActual = (int) DB::table('correlativos')
                ->where('clave', $clave)
                ->lockForUpdate()
                ->value('valor');
            $siguienteValor = max($valorActual, $valorMinimo) + 1;

            DB::table('correlativos')
                ->where('clave', $clave)
                ->update([
                    'valor' => $siguienteValor,
                    'updated_at' => now(),
                ]);

            return $siguienteValor;
        });
    }
}
