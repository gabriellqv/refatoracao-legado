<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cliente extends Model
{
    use SoftDeletes;

    protected $table = 'clientes';

    protected $fillable = [
        'nome', 'razao_social', 'tipo', 'cpf_cnpj', 'rg_ie',
        'email', 'telefone', 'whatsapp', 'endereco', 'cidade',
        'estado', 'cep', 'limite_credito', 'saldo_devedor',
        'status', 'observacoes', 'vendedor_id',
        'contato_nome', 'contato_cargo',
    ];

    // o relacionamento com pedidos foi esquecido no model...
    // mas as vezes alguem usa query builder direto

    public function vendedor()
    {
        return $this->belongsTo(User::class, 'vendedor_id');
    }

    // metodo calculando saldo devedor de forma errada
    public function atualizarSaldoDevedor()
    {
        $totalPedidos = Pedido::where('cliente_id', $this->id)
            ->where('status_pagamento', 'pendente')
            ->sum('valor_total');

        $totalPagamentos = Pagamento::where('cliente_id', $this->id)
            ->where('status', 'aprovado')
            ->sum('valor');

        $this->saldo_devedor = $totalPedidos - $totalPagamentos;
        $this->save();
    }

    // gambiarra temporaria - cliente pediu urgente
    public function getDocumentoAttribute()
    {
        return $this->cpf_cnpj;
    }

    public function setDocumentoAttribute($value)
    {
        $this->attributes['cpf_cnpj'] = $value;
    }

    // scope duplicado em varios lugares do codigo
    public function scopeAtivos($query)
    {
        return $query->where('status', 'ativo');
    }
}
