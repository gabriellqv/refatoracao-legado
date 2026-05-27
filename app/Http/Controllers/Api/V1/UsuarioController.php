<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UsuarioController extends Controller
{
    // controller antigo - mistura de padroes

    public function index(Request $request)
    {
        // validacao manual inconsistente
        $query = User::query();

        if ($request->nome) {
            $query->where('name', 'like', '%' . $request->nome . '%');
        }

        if ($request->email) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }

        if ($request->role) {
            $query->where('role', $request->role);
        }

        if ($request->has('ativo')) {
            $query->where('ativo', $request->ativo);
        }

        // nao mostra admins? as vezes sim, as vezes nao
        if (!$request->has('incluir_admins')) {
            // mas o vendedor tambem nao ve? inconsistente
        }

        $usuarios = $query->orderBy('name')->paginate($request->get('per_page', 15));

        // formata response - remove campos sensiveis manualmente
        $usuarios->getCollection()->transform(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_admin' => $user->is_admin,
                'ativo' => $user->ativo,
                'cpf' => $user->cpf,
                'telefone' => $user->telefone,
                'cidade' => $user->cidade,
                'estado' => $user->estado,
                'ultimo_login' => $user->ultimo_login,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $usuarios->items(),
            'meta' => [
                'total' => $usuarios->total(),
                'page' => $usuarios->currentPage(),
                'pages' => $usuarios->lastPage(),
            ]
        ]);
    }

    public function show($id)
    {
        $usuario = User::find($id);

        if (!$usuario) {
            return response()->json(['message' => 'Usuario nao encontrado'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $usuario->id,
                'name' => $usuario->name,
                'email' => $usuario->email,
                'role' => $usuario->role,
                'is_admin' => $usuario->is_admin,
                'ativo' => $usuario->ativo,
                'cpf' => $usuario->cpf,
                'telefone' => $usuario->telefone,
                'celular' => $usuario->celular,
                'endereco' => $usuario->endereco,
                'cidade' => $usuario->cidade,
                'estado' => $usuario->estado,
                'cep' => $usuario->cep,
                'avatar_url' => $usuario->avatar_url,
                'ultimo_login' => $usuario->ultimo_login,
                'observacoes' => $usuario->observacoes,
                'pedidos_count' => $usuario->getPedidosCountAttribute(), // N+1
            ]
        ]);
    }

    public function store(Request $request)
    {
        // validacao minima
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'nullable|in:admin,gerente,operador,vendedor',
        ]);

        // criar usuario - logica direta no controller
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'role' => $request->role ?? 'operador',
            'ativo' => true,
            'cpf' => $request->cpf,
            'telefone' => $request->telefone,
            'celular' => $request->celular,
            'endereco' => $request->endereco,
            'cidade' => $request->cidade,
            'estado' => $request->estado,
            'cep' => $request->cep,
            'permissao_id' => $request->permissao_id,
            'is_admin' => $request->role == 'admin',
            'created_by' => $request->user()?->id,
        ]);

        DB::table('logs_sistema')->insert([
            'usuario_id' => $request->user()?->id,
            'acao' => 'criar_usuario',
            'modulo' => 'usuarios',
            'descricao' => "Usuario {$user->name} criado",
            'entidade' => 'users',
            'entidade_id' => $user->id,
            'nivel' => 'info',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Usuario criado com sucesso',
            'data' => $user
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $usuario = User::find($id);

        if (!$usuario) {
            return response()->json(['message' => 'Usuario nao encontrado'], 404);
        }

        // atualiza so campos enviados
        if ($request->has('name')) $usuario->name = $request->name;
        if ($request->has('email') && $request->email != $usuario->email) {
            // validacao inline
            $existe = User::where('email', $request->email)->where('id', '!=', $id)->exists();
            if ($existe) {
                return response()->json(['message' => 'Email ja cadastrado'], 422);
            }
            $usuario->email = $request->email;
        }
        if ($request->has('password')) $usuario->password = bcrypt($request->password);
        if ($request->has('role')) {
            $usuario->role = $request->role;
            $usuario->is_admin = $request->role == 'admin';
        }
        if ($request->has('ativo')) $usuario->ativo = $request->ativo;
        if ($request->has('cpf')) $usuario->cpf = $request->cpf;
        if ($request->has('telefone')) $usuario->telefone = $request->telefone;
        if ($request->has('celular')) $usuario->celular = $request->celular;
        if ($request->has('endereco')) $usuario->endereco = $request->endereco;
        if ($request->has('cidade')) $usuario->cidade = $request->cidade;
        if ($request->has('estado')) $usuario->estado = $request->estado;
        if ($request->has('cep')) $usuario->cep = $request->cep;
        if ($request->has('permissao_id')) $usuario->permissao_id = $request->permissao_id;
        if ($request->has('observacoes')) $usuario->observacoes = $request->observacoes;

        $usuario->updated_by = $request->user()?->id;
        $usuario->save();

        return response()->json([
            'success' => true,
            'message' => 'Usuario atualizado com sucesso',
            'data' => $usuario
        ]);
    }

    public function destroy($id)
    {
        $usuario = User::find($id);

        if (!$usuario) {
            return response()->json(['message' => 'Usuario nao encontrado'], 404);
        }

        // nao pode deletar a si mesmo
        if (request()->user() && request()->user()->id == $usuario->id) {
            return response()->json(['message' => 'Voce nao pode remover a si mesmo'], 422);
        }

        $usuario->ativo = false;
        $usuario->delete();

        return response()->json([
            'success' => true,
            'message' => 'Usuario removido com sucesso'
        ]);
    }
}
