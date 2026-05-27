<?php

namespace App\Services;

use App\Models\Pedido;
use App\Models\Produto;
use App\Models\MovimentacaoEstoque;
use Illuminate\Support\Facades\DB;

class PedidoService
{
    // service criado depois - mas nem todos os controllers usam
    // algumas partes ainda fazem tudo direto no controller

    public function criarPedido(array $dados, $usuarioId)
    {
        // logica de negocio misturada com infra
        $pedido = new Pedido();
        $pedido->cliente_id = $dados['cliente_id'];
        $pedido->vendedor_id = $dados['vendedor_id'] ?? $usuarioId;
        $pedido->status = 'novo';
        $pedido->data_pedido = now();
        $pedido->forma_pagamento = $dados['forma_pagamento'] ?? 'dinheiro';
        $pedido->parcelas = $dados['parcelas'] ?? 1;
        $pedido->observacoes = $dados['observacoes'] ?? null;
        $pedido->valor_frete = $dados['valor_frete'] ?? 0;
        $pedido->transportadora = $dados['transportadora'] ?? null;
        $pedido->created_by = $usuarioId;
        $pedido->save();

        $pedido->gerarNumero();
        $pedido->save();

        return $pedido;
    }

    public function adicionarItens(Pedido $pedido, array $itens)
    {
        // metodo que processa itens - duplicado do controller
        $subtotal = 0;

        foreach ($itens as $item) {
            $produto = Produto::find($item['produto_id']);

            if (!$produto) {
                throw new \Exception("Produto ID {$item['produto_id']} nao encontrado");
            }

            $quantidade = $item['quantidade'] ?? 1;
            $precoUnitario = $item['preco_unitario'] ?? $produto->preco_venda;
            $precoTotal = $precoUnitario * $quantidade;
            $desconto = $item['desconto'] ?? 0;

            DB::table('pedido_produtos')->insert([
                'pedido_id' => $pedido->id,
                'produto_id' => $produto->id,
                'quantidade' => $quantidade,
                'preco_unitario' => $precoUnitario,
                'preco_total' => $precoTotal,
                'desconto' => $desconto,
                'observacao_item' => $item['observacao'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $subtotal += $precoTotal - $desconto;
        }

        $pedido->valor_subtotal = $subtotal;
        $pedido->valor_total = $subtotal - ($pedido->valor_desconto ?? 0) + ($pedido->valor_frete ?? 0);
        $pedido->save();

        return $pedido;
    }

    public function darBaixaEstoque(Pedido $pedido, $usuarioId)
    {
        // da baixa no estoque de todos os itens do pedido
        $itens = DB::table('pedido_produtos')
            ->where('pedido_id', $pedido->id)->get();

        foreach ($itens as $item) {
            $produto = Produto::find($item->produto_id);
            if ($produto) {
                $estoqueAnterior = $produto->estoque;
                $produto->estoque -= $item->quantidade;
                $produto->save();

                MovimentacaoEstoque::create([
                    'produto_id' => $produto->id,
                    'tipo' => 'saida',
                    'quantidade' => $item->quantidade,
                    'quantidade_anterior' => $estoqueAnterior,
                    'quantidade_posterior' => $produto->estoque,
                    'pedido_id' => $pedido->id,
                    'usuario_id' => $usuarioId,
                    'created_by' => $usuarioId,
                ]);
            }
        }
    }

    public function cancelarPedido(Pedido $pedido, $motivo, $usuarioId)
    {
        // estorna estoque
        $itens = DB::table('pedido_produtos')
            ->where('pedido_id', $pedido->id)->get();

        foreach ($itens as $item) {
            $produto = Produto::find($item->produto_id);
            if ($produto) {
                $estoqueAnterior = $produto->estoque;
                $produto->estoque += $item->quantidade;
                $produto->save();

                MovimentacaoEstoque::create([
                    'produto_id' => $produto->id,
                    'tipo' => 'devolucao',
                    'quantidade' => $item->quantidade,
                    'quantidade_anterior' => $estoqueAnterior,
                    'quantidade_posterior' => $produto->estoque,
                    'pedido_id' => $pedido->id,
                    'usuario_id' => $usuarioId,
                    'motivo' => $motivo,
                    'created_by' => $usuarioId,
                ]);
            }
        }

        $pedido->status = 'cancelado';
        $pedido->data_cancelamento = now();
        $pedido->motivo_cancelamento = $motivo;
        $pedido->updated_by = $usuarioId;
        $pedido->save();
    }

    public function recalcularTotal(Pedido $pedido)
    {
        // recalculo - duplicado em 3 lugares
        return $pedido->recalcularTotal();
    }
}
