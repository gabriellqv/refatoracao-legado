<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimentacaoEstoque extends Model
{
    protected $table = 'movimentacao_estoque';

    protected $fillable = [
        'produto_id', 'tipo', 'quantidade',
        'quantidade_anterior', 'quantidade_posterior',
        'pedido_id', 'usuario_id', 'motivo',
        'codigo_documento', 'numero_nota_fiscal',
        'valor_unitario', 'valor_total', 'lote', 'data_validade',
    ];

    protected $casts = [
        'data_validade' => 'date',
        'valor_unitario' => 'decimal:2',
        'valor_total' => 'decimal:2',
    ];

    public function produto()
    {
        return $this->belongsTo(Produto::class);
    }

    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
