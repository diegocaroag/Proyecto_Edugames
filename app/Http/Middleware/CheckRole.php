<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->estado !== 'Activo') {
            auth()->logout();

            return redirect()->route('login')->withErrors([
                'nombre_usuario' => 'Tu usuario no está activo.',
            ]);
        }

        if (! in_array((string) $user->id_rol, $roles, true)) {
            abort(403, 'No tienes permiso para acceder a este módulo.');
        }

        return $next($request);
    }
}