<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pagamento extends Model
{
    use SoftDeletes;

    protected $table = 'pagamentos';

    protected $fillable = [
        'pedido_id', 'cliente_id', 'valor', 'valor_pago',
        'metodo', 'parcelas', 'status',
        'codigo_transacao', 'bandeira_cartao', 'ultimos_digitos',
        'codigo_boleto', 'url_boleto', 'data_vencimento_boleto',
        'chave_pix', 'tipo_chave_pix',
        'data_pagamento', 'data_aprovacao',
        'gateway_pagamento', 'gateway_id_externo', 'gateway_response',
        'observacoes',
    ];

    protected $casts = [
        'data_vencimento_boleto' => 'datetime',
        'data_pagamento' => 'datetime',
        'data_aprovacao' => 'datetime',
        'gateway_response' => 'array',
        'valor' => 'decimal:2',
        'valor_pago' => 'decimal:2',
    ];

    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    // metodo para processar pagamento - logica errada
    public function processar()
    {
        // TODO: integrar com gateway
        $this->status = 'aprovado';
        $this->data_aprovacao = now();
        $this->save();

        $pedido = $this->pedido;
        if ($pedido) {
            $pedido->status_pagamento = 'aprovado';
            $pedido->save();
        }

        return true;
    }

    public function estornar()
    {
        // FIXME: precisa integrar com gateway para estorno real
        $this->status = 'estornado';
        $this->save();

        $pedido = $this->pedido;
        if ($pedido) {
            $pedido->status_pagamento = 'estornado';
            $pedido->save();
        }
    }

    public function scopeAprovados($query)
    {
        return $query->where('status', 'aprovado');
    }

    public function scopePendentes($query)
    {
        return $query->where('status', 'pendente');
    }
}
