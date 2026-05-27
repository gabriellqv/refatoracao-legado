<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ClienteController extends Controller
{
    // controller mais curto - foi o ultimo dev que mexeu, tentou organizar
    // mas ainda tem problemas

    public function index(Request $request)
    {
        $query = Cliente::query();

        // filtros - inconsistente com outros controllers
        if ($request->filled('nome')) {
            $query->where('nome', 'like', '%' . $request->nome . '%');
        }

        if ($request->filled('cpf_cnpj')) {
            // remove mascara manualmente
            $documento = preg_replace('/[^0-9]/', '', $request->cpf_cnpj);
            $query->where('cpf_cnpj', 'like', '%' . $documento . '%');
        }

        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            // default: so ativos - inconsistente com outros controllers
            if (!$request->filled('incluir_inativos')) {
                $query->where('status', 'ativo');
            }
        }

        if ($request->filled('vendedor_id')) {
            $query->where('vendedor_id', $request->vendedor_id);
        }

        $perPage = min((int) $request->get('per_page', 15), 100);

        $clientes = $query->orderBy('nome')->paginate($perPage);

        return response()->json([
            'data' => $clientes->items(),
            'meta' => [
                'current_page' => $clientes->currentPage(),
                'last_page' => $clientes->lastPage(),
                'total' => $clientes->total(),
            ]
        ]);
    }

    public function show($id)
    {
        $cliente = Cliente::with('vendedor')->find($id);

        if (!$cliente) {
            return response()->json([
                'success' => false,
                'message' => 'Cliente nao encontrado'
            ], 404);
        }

        // busca ultimos pedidos - query extra
        $ultimosPedidos = DB::table('pedidos')
            ->where('cliente_id', $cliente->id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get(['id', 'numero', 'valor_total', 'status', 'created_at']);

        return response()->json([
            'success' => true,
            'data' => [
                'cliente' => $cliente,
                'ultimos_pedidos' => $ultimosPedidos,
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nome' => 'required|string|max:255',
            'razao_social' => 'nullable|string|max:255',
            'tipo' => 'required|in:PF,PJ',
            'cpf_cnpj' => 'nullable|string|max:18',
            'rg_ie' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'telefone' => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:20',
            'endereco' => 'nullable|string',
            'cidade' => 'nullable|string|max:100',
            'estado' => 'nullable|string|size:2',
            'cep' => 'nullable|string|size:9',
            'limite_credito' => 'nullable|numeric|min:0',
            'vendedor_id' => 'nullable|exists:users,id',
            'status' => 'nullable|in:ativo,inativo,bloqueado',
            'observacoes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        // valida documento duplicado
        if ($request->cpf_cnpj) {
            $existe = Cliente::where('cpf_cnpj', $request->cpf_cnpj)
                ->where('id', '!=', $request->id ?? 0)
                ->exists();
            if ($existe) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Ja existe um cliente com este documento'
                ], 422);
            }
        }

        try {
            $cliente = Cliente::create([
                'nome' => $request->nome,
                'razao_social' => $request->razao_social,
                'tipo' => $request->tipo,
                'cpf_cnpj' => $request->cpf_cnpj,
                'rg_ie' => $request->rg_ie,
                'email' => $request->email,
                'telefone' => $request->telefone,
                'whatsapp' => $request->whatsapp ?? $request->telefone,
                'endereco' => $request->endereco,
                'cidade' => $request->cidade,
                'estado' => $request->estado,
                'cep' => $request->cep,
                'limite_credito' => $request->limite_credito ?? 0,
                'vendedor_id' => $request->vendedor_id,
                'status' => $request->status ?? 'ativo',
                'observacoes' => $request->observacoes,
                'created_by' => $request->user()?->id,
            ]);

            // log
            DB::table('logs_sistema')->insert([
                'usuario_id' => $request->user()?->id,
                'acao' => 'criar_cliente',
                'modulo' => 'clientes',
                'descricao' => "Cliente {$cliente->nome} criado",
                'entidade' => 'clientes',
                'entidade_id' => $cliente->id,
                'nivel' => 'info',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cliente criado com sucesso',
                'data' => $cliente
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao criar cliente'
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $cliente = Cliente::find($id);

        if (!$cliente) {
            return response()->json(['message' => 'Cliente nao encontrado'], 404);
        }

        // validacao leve
        $request->validate([
            'nome' => 'sometimes|string|max:255',
            'tipo' => 'sometimes|in:PF,PJ',
            'email' => 'sometimes|nullable|email|max:255',
            'status' => 'sometimes|in:ativo,inativo,bloqueado',
        ]);

        // atualiza so campos presentes
        $fillable = ['nome', 'razao_social', 'tipo', 'cpf_cnpj', 'rg_ie',
            'email', 'telefone', 'whatsapp', 'endereco', 'cidade', 'estado',
            'cep', 'limite_credito', 'vendedor_id', 'status', 'observacoes'];

        foreach ($fillable as $campo) {
            if ($request->has($campo)) {
                $cliente->$campo = $request->$campo;
            }
        }

        $cliente->updated_by = $request->user()?->id;
        $cliente->save();

        return response()->json([
            'success' => true,
            'message' => 'Cliente atualizado com sucesso',
            'data' => $cliente
        ]);
    }

    public function destroy($id)
    {
        $cliente = Cliente::find($id);

        if (!$cliente) {
            return response()->json(['message' => 'Cliente nao encontrado'], 404);
        }

        // verifica se tem pedidos pendentes
        $pedidosPendentes = DB::table('pedidos')
            ->where('cliente_id', $cliente->id)
            ->whereIn('status', ['novo', 'confirmado', 'separado', 'faturado'])
            ->exists();

        if ($pedidosPendentes) {
            return response()->json([
                'message' => 'Cliente possui pedidos pendentes. Cancele-os primeiro.'
            ], 422);
        }

        $cliente->delete();

        return response()->json([
            'success' => true,
            'message' => 'Cliente removido com sucesso'
        ]);
    }

    // endpoint de busca rapida pra autocomplete
    public function buscar(Request $request)
    {
        $q = $request->get('q', '');

        if (strlen($q) < 2) {
            return response()->json(['data' => []]);
        }

        // query SQL direta de novo
        $clientes = DB::select(
            "SELECT id, nome, cpf_cnpj, telefone, cidade, status
             FROM clientes
             WHERE (nome LIKE ? OR cpf_cnpj LIKE ?)
             AND deleted_at IS NULL
             AND status = 'ativo'
             ORDER BY nome
             LIMIT 20",
            ["%{$q}%", "%{$q}%"]
        );

        return response()->json(['data' => $clientes]);
    }
}
