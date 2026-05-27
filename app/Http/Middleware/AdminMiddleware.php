<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminMiddleware
{
    // middleware de admin - duplicado na pratica
    // tem o AutenticacaoMiddleware que ja devia fazer isso

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Nao autenticado'
            ], 401);
        }

        // verificacao de admin - inconsistente
        if (!$user->is_admin && $user->role != 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Acesso negado. Requer permissao de administrador.'
            ], 403);
        }

        return $next($request);
    }
}
