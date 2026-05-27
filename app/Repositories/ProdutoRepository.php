<?php

namespace App\Repositories;

use App\Models\Produto;
use Illuminate\Pagination\LengthAwarePaginator;

class ProdutoRepository
{
    // Repository implementado so pra produtos
    // Nenhum outro modulo tem repository
    // Foi uma tentativa de "organizar" que parou no meio

    public function buscarPorId($id)
    {
        return Produto::with('categoria')->find($id);
    }

    public function listarComFiltros(array $filtros = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Produto::query();

        if (!empty($filtros['nome'])) {
            $query->where('nome', 'like', '%' . $filtros['nome'] . '%');
        }

        if (!empty($filtros['sku'])) {
            $query->where(function($q) use ($filtros) {
                $q->where('sku', 'like', '%' . $filtros['sku'] . '%')
                  ->orWhere('codigo_barras', 'like', '%' . $filtros['sku'] . '%');
            });
        }

        if (!empty($filtros['categoria_id'])) {
            $query->where('categoria_id', $filtros['categoria_id']);
        }

        if (!empty($filtros['status'])) {
            $query->where('status', $filtros['status']);
        }

        if (!empty($filtros['estoque_baixo'])) {
            $query->whereRaw('estoque <= estoque_minimo');
        }

        return $query->orderBy('nome')->paginate($perPage);
    }

    public function criar(array $dados): Produto
    {
        return Produto::create($dados);
    }

    public function atualizar(Produto $produto, array $dados): Produto
    {
        $produto->update($dados);
        return $produto;
    }

    public function deletar(Produto $produto): void
    {
        $produto->delete();
    }

    public function buscarPorSku($sku)
    {
        return Produto::where('sku', $sku)->orWhere('codigo_barras', $sku)->first();
    }

    /**
     * Busca produtos com estoque baixo
     * 
     * @deprecated Usar scope estoqueBaixo no model
     */
    public function estoqueBaixo()
    {
        return Produto::whereRaw('estoque <= estoque_minimo')
            ->where('status', 'ativo')
            ->get();
    }
}
