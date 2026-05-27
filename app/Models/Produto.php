<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Produto extends Model
{
    use SoftDeletes;

    protected $table = 'produtos';

    protected $fillable = [
        'nome', 'descricao', 'sku', 'preco_custo', 'preco_venda',
        'preco_atacado', 'preco_promocional', 'margem_lucro',
        'estoque', 'estoque_minimo', 'estoque_maximo', 'unidade',
        'quantidade_caixa', 'categoria_id', 'marca_id',
        'imagem_principal', 'imagens_adicionais', 'status',
        'codigo_barras', 'ncm', 'peso_bruto', 'peso_liquido',
        'tags', 'fornecedor_padrao_id',
    ];

    protected $casts = [
        'imagens_adicionais' => 'array',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    // relacionamento com pedidos via pivot - mas a tabela pivot nao tem model
    public function pedidos()
    {
        return $this->belongsToMany(Pedido::class, 'pedido_produtos', 'produto_id', 'pedido_id')
            ->withPivot(['quantidade', 'preco_unitario', 'preco_total', 'desconto']);
    }

    // metodo de estoque - calculo duplicado em varios lugares
    public function atualizarEstoque($quantidade, $tipo = 'saida')
    {
        if ($tipo == 'saida') {
            $this->estoque -= $quantidade;
        } else {
            $this->estoque += $quantidade;
        }

        // FIXME: validar estoque negativo
        $this->save();
    }

    // calculo de margem - duplicado no controller tambem
    public function calcularMargem()
    {
        if ($this->preco_custo > 0) {
            return (($this->preco_venda - $this->preco_custo) / $this->preco_custo) * 100;
        }
        return 0;
    }

    public function verificarEstoqueMinimo()
    {
        return $this->estoque <= $this->estoque_minimo;
    }

    // scope que nao usa query scope direito - inconsistente
    public function scopeEstoqueBaixo($query)
    {
        return $query->whereRaw('estoque <= estoque_minimo');
    }

    public function scopeAtivos($query)
    {
        return $query->where('status', 'ativo');
    }
}
