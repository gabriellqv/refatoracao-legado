<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Pagamento;
use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PagamentoController extends Controller
{
    // controller feito as pressas - cliente pediu modulo de pagamentos urgente

    public function index(Request $request)
    {
        $query = Pagamento::query()->with('pedido');

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->metodo) {
            $query->where('metodo', $request->metodo);
        }

        if ($request->pedido_id) {
            $query->where('pedido_id', $request->pedido_id);
        }

        if ($request->cliente_id) {
            $query->where('cliente_id', $request->cliente_id);
        }

        // filtro por data
        if ($request->data_inicio && $request->data_fim) {
            $query->whereBetween('created_at', [
                $request->data_inicio . ' 00:00:00',
                $request->data_fim . ' 23:59:59'
            ]);
        }

        $pagamentos = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'data' => $pagamentos,
            'meta' => [
                'current_page' => $pagamentos->currentPage(),
                'last_page' => $pagamentos->lastPage(),
                'total' => $pagamentos->total(),
            ]
        ]);
    }

    public function show($id)
    {
        $pagamento = Pagamento::with(['pedido', 'pedido.cliente'])->find($id);

        if (!$pagamento) {
            return response()->json(['message' => 'Pagamento nao encontrado'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $pagamento
        ]);
    }

    public function store(Request $request)
    {
        // validacao superficial
        $request->validate([
            'pedido_id' => 'required|exists:pedidos,id',
            'valor' => 'required|numeric|min:0.01',
            'metodo' => 'required|in:dinheiro,cartao_credito,cartao_debito,boleto,pix,transferencia',
            'parcelas' => 'nullable|integer|min:1|max:12',
        ]);

        $pedido = Pedido::find($request->pedido_id);
        if (!$pedido) {
            return response()->json(['message' => 'Pedido nao encontrado'], 404);
        }

        try {
            $pagamento = new Pagamento();
            $pagamento->pedido_id = $request->pedido_id;
            $pagamento->cliente_id = $pedido->cliente_id;
            $pagamento->valor = $request->valor;
            $pagamento->metodo = $request->metodo;
            $pagamento->parcelas = $request->parcelas ?? 1;
            $pagamento->status = 'pendente';
            $pagamento->gateway_pagamento = 'gateway_proprio';

            // dados especificos por metodo
            if ($request->metodo == 'boleto') {
                // gerar boleto? nao, so salva placeholder
                $pagamento->codigo_boleto = 'BOL-' . time();
                $pagamento->url_boleto = '/boletos/' . $pagamento->codigo_boleto;
                $pagamento->data_vencimento_boleto = now()->addDays(3);
            }

            if (in_array($request->metodo, ['cartao_credito', 'cartao_debito'])) {
                $pagamento->bandeira_cartao = $request->bandeira ?? 'desconhecida';
                $pagamento->ultimos_digitos = $request->ultimos_digitos ?? '0000';
            }

            if ($request->metodo == 'pix') {
                $pagamento->chave_pix = $request->chave_pix;
                $pagamento->tipo_chave_pix = $request->tipo_chave_pix;
            }

            $pagamento->observacoes = $request->observacoes;
            $pagamento->created_by = $request->user()?->id;
            $pagamento->save();

            // log
            DB::table('logs_sistema')->insert([
                'usuario_id' => $request->user()?->id,
                'acao' => 'criar_pagamento',
                'modulo' => 'pagamentos',
                'descricao' => "Pagamento criado para pedido {$pedido->numero}",
                'entidade' => 'pagamentos',
                'entidade_id' => $pagamento->id,
                'nivel' => 'info',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Pagamento registrado com sucesso',
                'data' => $pagamento
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao registrar pagamento'
            ], 500);
        }
    }

    public function aprovar(Request $request, $id)
    {
        $pagamento = Pagamento::find($id);

        if (!$pagamento) {
            return response()->json(['message' => 'Pagamento nao encontrado'], 404);
        }

        if ($pagamento->status != 'pendente') {
            return response()->json([
                'message' => 'Pagamento ja foi processado'
            ], 422);
        }

        // processa pagamento
        $pagamento->processar();

        // atualiza pedido
        $pedido = $pagamento->pedido;
        if ($pedido) {
            $pedido->status_pagamento = 'aprovado';
            $pedido->save();
        }

        // log
        DB::table('logs_sistema')->insert([
            'usuario_id' => $request->user()?->id,
            'acao' => 'aprovar_pagamento',
            'modulo' => 'pagamentos',
            'descricao' => "Pagamento #{$pagamento->id} aprovado",
            'entidade' => 'pagamentos',
            'entidade_id' => $pagamento->id,
            'nivel' => 'info',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pagamento aprovado com sucesso'
        ]);
    }

    public function estornar(Request $request, $id)
    {
        $pagamento = Pagamento::find($id);

        if (!$pagamento) {
            return response()->json(['message' => 'Pagamento nao encontrado'], 404);
        }

        $pagamento->estornar();

        // log
        DB::table('logs_sistema')->insert([
            'usuario_id' => $request->user()?->id,
            'acao' => 'estornar_pagamento',
            'modulo' => 'pagamentos',
            'descricao' => "Pagamento #{$pagamento->id} estornado",
            'entidade' => 'pagamentos',
            'entidade_id' => $pagamento->id,
            'nivel' => 'warning',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pagamento estornado com sucesso'
        ]);
    }
}
