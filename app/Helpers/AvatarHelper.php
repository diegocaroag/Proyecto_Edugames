<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

if (! function_exists('edugames_avatar_url')) {
    function edugames_avatar_url($user = null): string
    {
        $user = $user ?? Auth::user();
        $mapaAvatares = [
            'gato' => 'FtGato.png',
            'oso' => 'FtOso.png',
            'conejo' => 'FtConejo.png',
            'panda' => 'FtOsoPanda.png',
            'zorro' => 'FtZorro.png',
            'leon' => 'FtLeon.png',
        ];

        $defaultUrl = asset('assets/img/FtGato.png');

        if (! $user) {
            return $defaultUrl;
        }

        $idUsuario = method_exists($user, 'getKey') ? $user->getKey() : ($user->id_usuario ?? $user->id ?? null);
        $tablaUsuario = method_exists($user, 'getTable') ? $user->getTable() : 'usuario';

        // 1. Revisar Cache o Sesión activa
        if ($idUsuario !== null) {
            $datos = Cache::get('edugames_avatar_' . $idUsuario) ?? session('edugames_avatar_' . $idUsuario);
            if (is_array($datos)) {
                if (($datos['modo'] ?? 'avatar') === 'foto' && ! empty($datos['foto_url'])) {
                    return (string) $datos['foto_url'];
                }
                $claveAvatar = strtolower((string) ($datos['avatar'] ?? ''));
                if (isset($mapaAvatares[$claveAvatar])) {
                    return asset('assets/img/' . $mapaAvatares[$claveAvatar]);
                }
            }
        }

        // 2. Revisar columnas en tabla usuario si existen
        if (Schema::hasTable($tablaUsuario)) {
            foreach (['avatar', 'foto_perfil', 'foto'] as $col) {
                if (Schema::hasColumn($tablaUsuario, $col) && ! empty($user->{$col})) {
                    $valor = (string) $user->{$col};
                    if (str_starts_with($valor, 'http') || str_starts_with($valor, '/storage/') || str_starts_with($valor, 'assets/')) {
                        return str_starts_with($valor, 'http') ? $valor : asset(ltrim($valor, '/'));
                    }
                    $clave = strtolower($valor);
                    if (isset($mapaAvatares[$clave])) {
                        return asset('assets/img/' . $mapaAvatares[$clave]);
                    }
                }
            }
        }

        // 3. Revisar tabla persona si tiene columna de foto/avatar
        $idPersona = $user->id_persona ?? null;
        if ($idPersona !== null && Schema::hasTable('persona')) {
            $pkPersona = Schema::hasColumn('persona', 'id_persona') ? 'id_persona' : 'id';
            $persona = DB::table('persona')->where($pkPersona, $idPersona)->first();
            if ($persona) {
                foreach (['avatar', 'foto_perfil', 'foto'] as $col) {
                    if (isset($persona->{$col}) && ! empty($persona->{$col})) {
                        $valor = (string) $persona->{$col};
                        if (str_starts_with($valor, 'http') || str_starts_with($valor, '/storage/') || str_starts_with($valor, 'assets/')) {
                            return str_starts_with($valor, 'http') ? $valor : asset(ltrim($valor, '/'));
                        }
                        $clave = strtolower($valor);
                        if (isset($mapaAvatares[$clave])) {
                            return asset('assets/img/' . $mapaAvatares[$clave]);
                        }
                    }
                }
            }
        }

        return $defaultUrl;
    }
}