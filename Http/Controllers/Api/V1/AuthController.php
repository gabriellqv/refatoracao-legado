<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    /**
     * Autenticacao legada - mistura de metodos
     * Alguns endpoints usam token, outros sanctum, outros jwt...
     */

    public function login(Request $request)
    {
        // validacao manual - inconsistente com outras partes
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
                'erros' => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            // FIXME: resposta inconsistente
            return response()->json([
                'success' => false,
                'message' => 'Credenciais invalidas'
            ], 401);
        }

        if (!$user->ativo) {
            return response()->json([
                'status' => 'error',
                'message' => 'Usuario inativo'
            ], 403);
        }

        // atualiza ultimo login
        $user->ultimo_login = now();
        $user->save();

        // token - usando sanctum em alguns lugares, passport em outros...
        // aqui ta manual
        $token = $user->createToken('api-token')->plainTextToken;

        // log manual - sem service
        \DB::table('logs_sistema')->insert([
            'usuario_id' => $user->id,
            'acao' => 'login',
            'modulo' => 'autenticacao',
            'descricao' => 'Login realizado',
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'nivel' => 'info',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $responseData = [
            'status' => 'success',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'is_admin' => $user->is_admin,
                    // inconsistente - as vezes manda avatar_url, as vezes avatar
                    'avatar' => $user->avatar_url,
                ],
                'token' => $token,
                'token_type' => 'Bearer',
            ]
        ];

        return response()->json($responseData);
    }

    public function logout(Request $request)
    {
        // as vezes da erro se nao tiver token
        try {
            $request->user()->currentAccessToken()->delete();

            // log
            \DB::table('logs_sistema')->insert([
                'usuario_id' => $request->user()->id,
                'acao' => 'logout',
                'modulo' => 'autenticacao',
                'descricao' => 'Logout realizado',
                'ip' => $request->ip(),
                'nivel' => 'info',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            // nao faz nada, so ignora o erro
            // gambiarra temporaria
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Logout realizado com sucesso'
        ]);
    }

    public function register(Request $request)
    {
        // metodo de registro que ninguem usa mais - mas ninguem removeu
        // cliente pediu pra manter "por enquanto"

        // validacao duplicada com outros lugares
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'cpf' => 'nullable|string|max:14',
            'telefone' => 'nullable|string|max:20',
        ]);

        try {
            $user = new User();
            $user->name = $request->name;
            $user->email = $request->email;
            $user->password = Hash::make($request->password);
            $user->cpf = $request->cpf ?? null;
            $user->telefone = $request->telefone ?? null;
            $user->celular = $request->telefone; // duplicando telefone no celular
            $user->role = 'operador';
            $user->ativo = true;
            $user->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Usuario criado com sucesso',
                'data' => $user
            ], 201);

        } catch (\Exception $e) {
            // tratamento de erro generico
            return response()->json([
                'success' => false,
                'message' => 'Erro ao criar usuario: ' . $e->getMessage()
            ], 500);
        }
    }

    public function me(Request $request)
    {
        // endpoint que retorna dados do usuario logado
        // inconsistente - retorna estruturas diferentes de outros endpoints
        $user = $request->user();

        if (!$user) {
            return response()->json(['error' => 'Nao autenticado'], 401);
        }

        return response()->json([
            'id' => $user->id,
            'nome' => $user->name,
            'email' => $user->email,
            'cpf' => $user->cpf,
            'telefone' => $user->telefone,
            'celular' => $user->celular,
            'role' => $user->role,
            'is_admin' => $user->is_admin,
            'isAdmin' => $user->isAdmin(), // camelCase misturado com snake_case
            'ultimoLogin' => $user->ultimo_login,
            'permissao_id' => $user->permissao_id,
        ]);
    }

    // metodo legado de login antigo - ninguem removeu
    public function loginLegado(Request $request)
    {
        $email = $request->input('email');
        $senha = $request->input('senha'); // campo em portugues

        // query SQL direta
        $user = \DB::select("SELECT * FROM users WHERE email = ? LIMIT 1", [$email]);

        if (empty($user)) {
            return response()->json(['erro' => 'Usuario nao encontrado'], 404);
        }

        $user = $user[0];

        if (!Hash::check($senha, $user->password)) {
            return response()->json(['erro' => 'Senha incorreta'], 401);
        }

        // token legado
        $token = bin2hex(random_bytes(32));

        \DB::table('tokens_legado')->insert([
            'usuario_id' => $user->id,
            'token' => $token,
            'tipo' => 'api',
            'expira_em' => now()->addDays(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'token' => $token,
            'user' => $user
        ]);
    }
}
