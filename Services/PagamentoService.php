<?php

namespace App\Services;

use App\Models\Pagamento;
use App\Models\Pedido;

class PagamentoService
{
    // service parcial - nem todo mundo usa
    // alguns controllers ainda processam pagamento direto

    public function registrar(Pedido $pedido, array $dados, $usuarioId)
    {
        $pagamento = new Pagamento();
        $pagamento->pedido_id = $pedido->id;
        $pagamento->cliente_id = $pedido->cliente_id;
        $pagamento->valor = $dados['valor'];
        $pagamento->metodo = $dados['metodo'] ?? 'dinheiro';
        $pagamento->parcelas = $dados['parcelas'] ?? 1;
        $pagamento->status = 'pendente';
        $pagamento->gateway_pagamento = $dados['gateway'] ?? 'gateway_proprio';

        if (isset($dados['codigo_transacao'])) {
            $pagamento->codigo_transacao = $dados['codigo_transacao'];
        }

        if (isset($dados['bandeira'])) {
            $pagamento->bandeira_cartao = $dados['bandeira'];
        }

        if (isset($dados['ultimos_digitos'])) {
            $pagamento->ultimos_digitos = $dados['ultimos_digitos'];
        }

        $pagamento->created_by = $usuarioId;
        $pagamento->save();

        return $pagamento;
    }

    /**
     * Processar pagamento via gateway
     * 
     * TODO: integrar com gateway de verdade
     */
    public function processar(Pagamento $pagamento)
    {
        // simulacao de processamento
        $pagamento->status = 'aprovado';
        $pagamento->data_aprovacao = now();
        $pagamento->codigo_transacao = 'TRX-' . strtoupper(uniqid());
        $pagamento->gateway_response = json_encode([
            'status' => 'approved',
            'transaction_id' => $pagamento->codigo_transacao,
            'processed_at' => now()->toISOString(),
        ]);
        $pagamento->save();

        // atualiza status do pedido
        $pedido = $pagamento->pedido;
        if ($pedido) {
            $pedido->status_pagamento = 'aprovado';
            $pedido->save();
        }

        return $pagamento;
    }

    /**
     * Calcular total de pagamentos recebidos no periodo
     */
    public function totalRecebido($dataInicio, $dataFim)
    {
        return Pagamento::where('status', 'aprovado')
            ->whereBetween('data_aprovacao', [$dataInicio, $dataFim])
            ->sum('valor');
    }
}
