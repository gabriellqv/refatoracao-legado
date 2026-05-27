<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pedido extends Model
{
    use SoftDeletes;

    protected $table = 'pedidos';

    protected $fillable = [
        'numero', 'cliente_id', 'vendedor_id',
        'valor_subtotal', 'valor_desconto', 'valor_acrescimo',
        'valor_frete', 'valor_total', 'status',
        'data_pedido', 'data_confirmacao', 'data_faturamento',
        'data_envio', 'data_entrega', 'data_cancelamento',
        'transportadora', 'codigo_rastreio',
        'forma_pagamento', 'parcelas', 'status_pagamento',
        'observacoes', 'observacoes_internas',
        'origem_pedido', 'pedido_urgente', 'prioridade',
        'motivo_cancelamento',
    ];

    protected $casts = [
        'data_pedido' => 'datetime',
        'data_confirmacao' => 'datetime',
        'data_faturamento' => 'datetime',
        'data_envio' => 'datetime',
        'data_entrega' => 'datetime',
        'data_cancelamento' => 'datetime',
        'pedido_urgente' => 'boolean',
        'valor_subtotal' => 'decimal:2',
        'valor_desconto' => 'decimal:2',
        'valor_acrescimo' => 'decimal:2',
        'valor_frete' => 'decimal:2',
        'valor_total' => 'decimal:2',
    ];

    // tem hasMany e belongsTo espalhados - inconsistente
    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function vendedor()
    {
        return $this->belongsTo(User::class, 'vendedor_id');
    }

    public function produtos()
    {
        return $this->belongsToMany(Produto::class, 'pedido_produtos', 'pedido_id', 'produto_id')
            ->withPivot(['quantidade', 'preco_unitario', 'preco_total', 'desconto', 'observacao_item']);
    }

    public function pagamentos()
    {
        return $this->hasMany(Pagamento::class);
    }

    // items do pedido como array - metodo legado
    public function itens()
    {
        // query direta, sem relacionamento
        return \DB::table('pedido_produtos')
            ->join('produtos', 'pedido_produtos.produto_id', '=', 'produtos.id')
            ->where('pedido_produtos.pedido_id', $this->id)
            ->select('pedido_produtos.*', 'produtos.nome as produto_nome', 'produtos.sku')
            ->get();
    }

    // calculo duplicado em 3 lugares
    public function recalcularTotal()
    {
        $itens = \DB::table('pedido_produtos')
            ->where('pedido_id', $this->id)
            ->get();

        $subtotal = 0;
        foreach ($itens as $item) {
            $subtotal += $item->preco_total - $item->desconto;
        }

        $this->valor_subtotal = $subtotal;
        $this->valor_total = $subtotal - $this->valor_desconto + $this->valor_acrescimo + $this->valor_frete;
        $this->save();
    }

    // gerar numero do pedido - as vezes gera duplicado (race condition)
    public function gerarNumero()
    {
        if (empty($this->numero)) {
            $ultimo = self::orderBy('id', 'desc')->first();
            $proximo = $ultimo ? $ultimo->id + 1 : 1;
            $this->numero = 'PED-' . date('Ymd') . '-' . str_pad($proximo, 6, '0', STR_PAD_LEFT);
        }
        return $this->numero;
    }

    public function scopePendentes($query)
    {
        return $query->whereIn('status', ['novo', 'confirmado', 'separado']);
    }

    public function scopeDoVendedor($query, $vendedorId)
    {
        return $query->where('vendedor_id', $vendedorId);
    }
}
