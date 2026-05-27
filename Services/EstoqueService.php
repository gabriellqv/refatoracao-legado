<?php

namespace App\Services;

use App\Models\Produto;
use App\Models\MovimentacaoEstoque;
use Illuminate\Support\Facades\DB;

class EstoqueService
{
    /**
     * Service de estoque - parcialmente usado
     * Alguns lugares ainda atualizam estoque direto no controller
     */

    public function movimentar(int $produtoId, string $tipo, int $quantidade, $motivo = null, $usuarioId = null)
    {
        $produto = Produto::find($produtoId);

        if (!$produto) {
            throw new \Exception('Produto nao encontrado');
        }

        $quantidadeAnterior = $produto->estoque;
        $novaQuantidade = $quantidadeAnterior;

        switch ($tipo) {
            case 'entrada':
                $novaQuantidade = $quantidadeAnterior + $quantidade;
                break;
            case 'saida':
                // FIXME: permitir estoque negativo?
                $novaQuantidade = $quantidadeAnterior - $quantidade;
                break;
            case 'ajuste':
                $novaQuantidade = $quantidade;
                break;
            case 'perda':
                $novaQuantidade = $quantidadeAnterior - $quantidade;
                $tipo = 'perda'; // redundante mas ok
                break;
            default:
                throw new \Exception('Tipo de movimentacao invalido');
        }

        $produto->estoque = $novaQuantidade;
        $produto->save();

        // registra movimentacao
        $mov = MovimentacaoEstoque::create([
            'produto_id' => $produto->id,
            'tipo' => $tipo,
            'quantidade' => $quantidade,
            'quantidade_anterior' => $quantidadeAnterior,
            'quantidade_posterior' => $novaQuantidade,
            'usuario_id' => $usuarioId,
            'motivo' => $motivo,
            'created_by' => $usuarioId,
        ]);

        // verifica estoque baixo - notificacao direta
        if ($produto->verificarEstoqueMinimo()) {
            $this->notificarEstoqueBaixo($produto);
        }

        return $mov;
    }

    public function verificarEstoqueBaixo()
    {
        $produtos = Produto::whereRaw('estoque <= estoque_minimo')
            ->where('status', 'ativo')
            ->get();

        $alertas = [];
        foreach ($produtos as $produto) {
            $alertas[] = [
                'produto' => $produto->nome,
                'estoque' => $produto->estoque,
                'minimo' => $produto->estoque_minimo,
                'sku' => $produto->sku ?? $produto->codigo_barras,
            ];
        }

        return $alertas;
    }

    /**
     * Calcula valor total do estoque
     * 
     * @deprecated Usar relatorio de produtos
     */
    public function calcularValorEstoque()
    {
        $produtos = Produto::where('status', 'ativo')->get();

        $valorCusto = 0;
        $valorVenda = 0;

        foreach ($produtos as $produto) {
            $valorCusto += $produto->estoque * $produto->preco_custo;
            $valorVenda += $produto->estoque * $produto->preco_venda;
        }

        return [
            'valor_custo' => $valorCusto,
            'valor_venda' => $valorVenda,
            'lucro_potencial' => $valorVenda - $valorCusto,
        ];
    }

    private function notificarEstoqueBaixo(Produto $produto)
    {
        // notificacao direta no banco - sem fila
        try {
            DB::table('notificacoes')->insert([
                'tipo' => 'estoque',
                'titulo' => 'Estoque Baixo',
                'mensagem' => "Produto {$produto->nome} esta com estoque baixo ({$produto->estoque} unidades)",
                'canal' => 'sistema',
                'reference_id' => $produto->id,
                'reference_type' => 'produto',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            // ignora - nao pode parar a operacao
        }
    }
}
