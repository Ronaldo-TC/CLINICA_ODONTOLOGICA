<?php

namespace App\Support;

class RecursosFrontend
{
    public static function compilado(string $entrada): bool
    {
        $archivo = public_path('build/manifest.json');
        if (! is_file($archivo) || is_file(public_path('hot'))) {
            return false;
        }
        $datos = json_decode((string) file_get_contents($archivo), true);

        return isset($datos[$entrada]['file']) && is_file(public_path('build/'.$datos[$entrada]['file']));
    }

    public static function threeLocal(): bool
    {
        return is_file(public_path('vendor/three/build/three.module.js'))
            && is_file(public_path('vendor/three/examples/jsm/controls/OrbitControls.js'))
            && is_file(public_path('vendor/three/examples/jsm/loaders/GLTFLoader.js'));
    }
}
