<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AutenticacaoMiddleware
{
    // middleware de autenticacao - logica duplicada em varios lugares
    // tem sanctum, tem passport, tem token legado...

    public function handle(Request $request, Closure $next)
    {
        // tenta autenticar de varias formas
        $token = $request->bearerToken();

        if (!$token) {
            // tenta pegar do header legado
            $token = $request->header('X-API-Token');
        }

        if (!$token) {
            // tenta pegar do query string - inseguro
            $token = $request->query('api_token');
        }

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Token nao fornecido',
                'error' => 'Unauthenticated'
            ], 401);
        }

        // verifica token legado primeiro
        $tokenLegado = \DB::table('tokens_legado')
            ->where('token', $token)
            ->where('usado', false)
            ->where(function($q) {
                $q->whereNull('expira_em')
                  ->orWhere('expira_em', '>', now());
            })
            ->first();

        if ($tokenLegado) {
            $user = \App\Models\User::find($tokenLegado->usuario_id);
            if ($user && $user->ativo) {
                auth()->setUser($user);
                return $next($request);
            }
        }

        // se nao for token legado, tenta sanctum
        // mas sanctum nem sempre ta configurado... entao ignora erro
        try {
            if (auth()->check()) {
                return $next($request);
            }
        } catch (\Exception $e) {
            // ignora
        }

        return response()->json([
            'success' => false,
            'message' => 'Token invalido ou expirado'
        ], 401);
    }
}
