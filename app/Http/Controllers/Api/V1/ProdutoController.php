<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Produto;
use App\Models\Categoria;
use App\Models\MovimentacaoEstoque;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProdutoController extends Controller
{
    // Controller gigante - 400+ linhas
    // Mistura Eloquent, Query Builder, logica de negocio e validacao

    public function index(Request $request)
    {
        // validacao manual que deveria estar num FormRequest
        $perPage = $request->get('per_page', 15);
        if (!is_numeric($perPage) || $perPage > 100) {
            $perPage = 15;
        }

        // query misturada - as vezes eloquent, as vezes DB
        $query = Produto::query();

        // filtros manualmente aplicados
        if ($request->has('nome')) {
            $query->where('nome', 'like', '%' . $request->nome . '%');
        }

        if ($request->has('sku')) {
            // buscam sku E codigo_barras - inconsistente
            $query->where(function($q) use ($request) {
                $q->where('sku', 'like', '%' . $request->sku . '%')
                  ->orWhere('codigo_barras', 'like', '%' . $request->sku . '%');
            });
        }

        if ($request->has('categoria_id')) {
            $query->where('categoria_id', $request->categoria_id);
        }

        if ($request->has('status')) {
            // as vezes usa status, as vezes deletado...
            if ($request->status == 'deletados') {
                $query->onlyTrashed();
            } else {
                $query->where('status', $request->status);
            }
        }

        // filtro de estoque baixo - N+1 potencial
        if ($request->has('estoque_baixo') && $request->estoque_baixo) {
            $query->whereRaw('estoque <= estoque_minimo');
        }

        // ordenacao
        $orderBy = $request->get('order_by', 'nome');
        $orderDir = $request->get('order_dir', 'asc');
        $allowedOrders = ['nome', 'preco_venda', 'estoque', 'created_at'];
        if (in_array($orderBy, $allowedOrders)) {
            $query->orderBy($orderBy, $orderDir);
        }

        // include categoria - N+1 as vezes
        if ($request->has('with_categoria')) {
            $query->with('categoria');
        }

        $produtos = $query->paginate($perPage);

        // formata response de forma inconsistente
        $data = $produtos->map(function ($produto) {
            $item = [
                'id' => $produto->id,
                'nome' => $produto->nome,
                'sku' => $produto->sku ?? $produto->codigo_barras, // gambiarra
                'descricao' => $produto->descricao,
                'preco_venda' => (float) $produto->preco_venda,
                'preco_atacado' => (float) $produto->preco_atacado,
                'preco_custo' => (float) $produto->preco_custo,
                'estoque' => (int) $produto->estoque,
                'estoque_minimo' => (int) $produto->estoque_minimo,
                'estoque_baixo' => $produto->verificarEstoqueMinimo(),
                'status' => $produto->status,
                'categoria' => $produto->categoria ? $produto->categoria->nome : null,
                // as vezes manda created_at, as vezes nao
            ];
            return $item;
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $produtos->currentPage(),
                'last_page' => $produtos->lastPage(),
                'total' => $produtos->total(),
                'per_page' => $produtos->perPage(),
            ]
        ]);
    }

    public function show($id)
    {
        // busca de formas diferentes dependendo do parametro
        if (is_numeric($id)) {
            $produto = Produto::with('categoria')->find($id);
        } else {
            // busca por slug? mas slug nao existe na tabela...
            $produto = Produto::where('sku', $id)->orWhere('codigo_barras', $id)->first();
        }

        if (!$produto) {
            return response()->json([
                'success' => false,
                'message' => 'Produto nao encontrado'
            ], 404);
        }

        // response com muita informacao - as vezes pesada
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $produto->id,
                'nome' => $produto->nome,
                'descricao' => $produto->descricao,
                'sku' => $produto->sku,
                'codigo_barras' => $produto->codigo_barras,
                'ncm' => $produto->ncm,
                'preco_custo' => (float) $produto->preco_custo,
                'preco_venda' => (float) $produto->preco_venda,
                'preco_atacado' => (float) $produto->preco_atacado,
                'preco_promocional' => (float) $produto->preco_promocional,
                'margem_lucro' => (float) $produto->margem_lucro,
                'estoque' => (int) $produto->estoque,
                'estoque_minimo' => (int) $produto->estoque_minimo,
                'unidade' => $produto->unidade,
                'quantidade_caixa' => $produto->quantidade_caixa,
                'categoria' => $produto->categoria ? [
                    'id' => $produto->categoria->id,
                    'nome' => $produto->categoria->nome
                ] : null,
                'imagem_principal' => $produto->imagem_principal,
                'peso_bruto' => $produto->peso_bruto,
                'peso_liquido' => $produto->peso_liquido,
                'tags' => $produto->tags ? explode(',', $produto->tags) : [],
                'status' => $produto->status,
                'created_at' => $produto->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $produto->updated_at?->format('Y-m-d H:i:s'),
            ]
        ]);
    }

    public function store(Request $request)
    {
        // validacao manual enorme
        $validator = Validator::make($request->all(), [
            'nome' => 'required|string|max:255',
            'descricao' => 'nullable|string',
            'sku' => 'nullable|string|max:50|unique:produtos,sku',
            'preco_custo' => 'required|numeric|min:0',
            'preco_venda' => 'required|numeric|min:0',
            'preco_atacado' => 'nullable|numeric|min:0',
            'preco_promocional' => 'nullable|numeric|min:0',
            'estoque' => 'nullable|integer|min:0',
            'estoque_minimo' => 'nullable|integer|min:0',
            'unidade' => 'nullable|string|max:10',
            'categoria_id' => 'nullable|exists:categorias,id',
            'marca_id' => 'nullable|integer',
            'imagem_principal' => 'nullable|string|max:500',
            'codigo_barras' => 'nullable|string|max:100',
            'ncm' => 'nullable|string|max:10',
            'peso_bruto' => 'nullable|numeric',
            'peso_liquido' => 'nullable|numeric',
            'tags' => 'nullable|string',
            'status' => 'nullable|in:ativo,inativo,descontinuado',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'erros' => $validator->errors()
            ], 422);
        }

        // calculo de margem duplicado
        $margem = 0;
        if ($request->preco_custo > 0) {
            $margem = (($request->preco_venda - $request->preco_custo) / $request->preco_custo) * 100;
        }

        try {
            $produto = Produto::create([
                'nome' => $request->nome,
                'descricao' => $request->descricao,
                'sku' => $request->sku,
                'preco_custo' => $request->preco_custo,
                'preco_venda' => $request->preco_venda,
                'preco_atacado' => $request->preco_atacado ?? null,
                'preco_promocional' => $request->preco_promocional ?? null,
                'margem_lucro' => round($margem, 2),
                'estoque' => $request->estoque ?? 0,
                'estoque_minimo' => $request->estoque_minimo ?? 0,
                'unidade' => $request->unidade ?? 'UN',
                'categoria_id' => $request->categoria_id,
                'marca_id' => $request->marca_id,
                'imagem_principal' => $request->imagem_principal,
                'codigo_barras' => $request->codigo_barras,
                'ncm' => $request->ncm,
                'peso_bruto' => $request->peso_bruto,
                'peso_liquido' => $request->peso_liquido,
                'tags' => $request->tags,
                'status' => $request->status ?? 'ativo',
                'created_by' => $request->user() ? $request->user()->id : null,
            ]);

            // log
            \DB::table('logs_sistema')->insert([
                'usuario_id' => $request->user() ? $request->user()->id : null,
                'acao' => 'criar_produto',
                'modulo' => 'produtos',
                'descricao' => "Produto {$produto->nome} criado",
                'entidade' => 'produtos',
                'entidade_id' => $produto->id,
                'nivel' => 'info',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Produto criado com sucesso',
                'data' => $produto
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao criar produto: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        // validacao diferente do store - inconsistente
        $produto = Produto::find($id);

        if (!$produto) {
            return response()->json([
                'success' => false,
                'message' => 'Produto nao encontrado'
            ], 404);
        }

        // validacao simples, confiando na entrada
        $produto->nome = $request->nome ?? $produto->nome;
        $produto->descricao = $request->descricao ?? $produto->descricao;
        $produto->sku = $request->sku ?? $produto->sku;
        $produto->preco_custo = $request->preco_custo ?? $produto->preco_custo;
        $produto->preco_venda = $request->preco_venda ?? $produto->preco_venda;
        $produto->preco_atacado = $request->preco_atacado ?? $produto->preco_atacado;
        $produto->preco_promocional = $request->preco_promocional ?? $produto->preco_promocional;
        $produto->estoque = $request->estoque ?? $produto->estoque;
        $produto->estoque_minimo = $request->estoque_minimo ?? $produto->estoque_minimo;
        $produto->unidade = $request->unidade ?? $produto->unidade;
        $produto->categoria_id = $request->categoria_id ?? $produto->categoria_id;
        $produto->status = $request->status ?? $produto->status;
        $produto->updated_by = $request->user() ? $request->user()->id : null;

        // recalcula margem - duplicado
        if ($request->has('preco_custo') || $request->has('preco_venda')) {
            if ($produto->preco_custo > 0) {
                $produto->margem_lucro = (($produto->preco_venda - $produto->preco_custo) / $produto->preco_custo) * 100;
            }
        }

        $produto->save();

        return response()->json([
            'success' => true,
            'message' => 'Produto atualizado com sucesso',
            'data' => $produto
        ]);
    }

    public function destroy($id)
    {
        $produto = Produto::find($id);

        if (!$produto) {
            return response()->json(['message' => 'Produto nao encontrado'], 404);
        }

        // soft delete
        $produto->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produto removido com sucesso'
        ]);
    }

    // endpoint especifico para atualizar estoque
    public function atualizarEstoque(Request $request)
    {
        // validacao manual de novo
        $validator = Validator::make($request->all(), [
            'produto_id' => 'required|exists:produtos,id',
            'quantidade' => 'required|integer|min:1',
            'tipo' => 'required|in:entrada,saida,ajuste',
            'motivo' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['erros' => $validator->errors()], 422);
        }

        $produto = Produto::find($request->produto_id);

        $quantidadeAnterior = $produto->estoque;

        if ($request->tipo == 'entrada') {
            $produto->estoque += $request->quantidade;
        } elseif ($request->tipo == 'saida' || $request->tipo == 'ajuste') {
            // FIXME: nao valida estoque negativo direito
            if ($request->tipo == 'saida' && $produto->estoque < $request->quantidade) {
                // cliente pediu pra permitir estoque negativo temporariamente
                // voltar atras depois
                // $produto->estoque -= $request->quantidade;
                // por enquanto so trava com erro
                return response()->json([
                    'success' => false,
                    'message' => 'Estoque insuficiente'
                ], 400);
            }
            $produto->estoque -= $request->quantidade;
        }

        $produto->save();

        // cria movimentacao
        MovimentacaoEstoque::create([
            'produto_id' => $produto->id,
            'tipo' => $request->tipo,
            'quantidade' => $request->quantidade,
            'quantidade_anterior' => $quantidadeAnterior,
            'quantidade_posterior' => $produto->estoque,
            'usuario_id' => $request->user() ? $request->user()->id : null,
            'motivo' => $request->motivo,
            'created_by' => $request->user() ? $request->user()->id : null,
        ]);

        // log
        \DB::table('logs_sistema')->insert([
            'usuario_id' => $request->user() ? $request->user()->id : null,
            'acao' => 'atualizar_estoque',
            'modulo' => 'estoque',
            'descricao' => "Estoque do produto {$produto->nome} atualizado: {$request->tipo} {$request->quantidade}",
            'entidade' => 'produtos',
            'entidade_id' => $produto->id,
            'nivel' => 'info',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // verifica estoque baixo e notifica - logica repetida em varios lugares
        if ($produto->estoque <= $produto->estoque_minimo) {
            \DB::table('notificacoes')->insert([
                'tipo' => 'estoque',
                'titulo' => 'Estoque Baixo',
                'mensagem' => "Produto {$produto->nome} esta com estoque baixo ({$produto->estoque} unidades)",
                'canal' => 'sistema',
                'reference_id' => $produto->id,
                'reference_type' => 'produto',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Estoque atualizado com sucesso',
            'data' => [
                'produto' => $produto->nome,
                'quantidade_anterior' => $quantidadeAnterior,
                'quantidade_atual' => $produto->estoque,
            ]
        ]);
    }

    // endpoint de busca rapida - completamente diferente do index
    public function buscar(Request $request)
    {
        // query SQL direta, sem Eloquent
        $termo = $request->get('q', '');

        if (strlen($termo) < 2) {
            return response()->json(['data' => []]);
        }

        // SQL injection? nao, mas ta feio
        $produtos = DB::select(
            "SELECT id, nome, sku, codigo_barras, preco_venda, estoque, status
             FROM produtos
             WHERE (nome LIKE ? OR sku LIKE ? OR codigo_barras LIKE ?)
             AND deleted_at IS NULL
             AND status = 'ativo'
             LIMIT 20",
            ["%{$termo}%", "%{$termo}%", "%{$termo}%"]
        );

        return response()->json([
            'data' => $produtos,
            'total' => count($produtos),
        ]);
    }

    // endpoint pra retornar produtos com estoque baixo
    public function estoqueBaixo(Request $request)
    {
        // mais uma forma diferente de fazer query
        $produtos = Produto::whereRaw('estoque <= estoque_minimo')
            ->where('status', 'ativo')
            ->orderBy('estoque', 'asc')
            ->get(['id', 'nome', 'sku', 'estoque', 'estoque_minimo', 'unidade']);

        return response()->json([
            'data' => $produtos,
            'total' => $produtos->count(),
        ]);
    }

    // endpoint de relatorio de produtos - devia estar no RelatorioController
    public function relatorio(Request $request)
    {
        // query pesada, N+1 classico
        $produtos = Produto::with('categoria')->where('status', 'ativo')->get();

        $relatorio = [];
        foreach ($produtos as $produto) {
            // N+1: pra cada produto faz query de movimentacao
            $ultimaMovimentacao = MovimentacaoEstoque::where('produto_id', $produto->id)
                ->orderBy('created_at', 'desc')
                ->first();

            // calcula valor total em estoque
            $valorEstoque = $produto->estoque * $produto->preco_custo;
            $valorVenda = $produto->estoque * $produto->preco_venda;

            $relatorio[] = [
                'id' => $produto->id,
                'nome' => $produto->nome,
                'categoria' => $produto->categoria ? $produto->categoria->nome : '-',
                'estoque' => $produto->estoque,
                'preco_custo' => (float) $produto->preco_custo,
                'preco_venda' => (float) $produto->preco_venda,
                'margem' => $produto->calcularMargem(),
                'valor_estoque_custo' => round($valorEstoque, 2),
                'valor_estoque_venda' => round($valorVenda, 2),
                'ultima_movimentacao' => $ultimaMovimentacao ? $ultimaMovimentacao->created_at->format('d/m/Y H:i') : null,
            ];
        }

        return response()->json([
            'data' => $relatorio,
            'gerado_em' => now()->format('Y-m-d H:i:s'),
        ]);
    }
}
