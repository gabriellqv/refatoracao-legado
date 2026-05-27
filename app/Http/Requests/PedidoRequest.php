<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PedidoRequest extends FormRequest
{
    // FormRequest que so existe em um lugar
    // outros controllers ainda validam manualmente

    public function authorize(): bool
    {
        // TODO: verificar permissao do usuario
        return true;
    }

    public function rules(): array
    {
        return [
            'cliente_id' => 'required|exists:clientes,id',
            'vendedor_id' => 'nullable|exists:users,id',
            'itens' => 'required|array|min:1',
            'itens.*.produto_id' => 'required|exists:produtos,id',
            'itens.*.quantidade' => 'required|integer|min:1',
            'itens.*.preco_unitario' => 'nullable|numeric|min:0',
            'itens.*.desconto' => 'nullable|numeric|min:0',
            'valor_frete' => 'nullable|numeric|min:0',
            'valor_desconto' => 'nullable|numeric|min:0',
            'forma_pagamento' => 'nullable|in:dinheiro,cartao_credito,cartao_debito,boleto,pix',
            'parcelas' => 'nullable|integer|min:1|max:12',
            'observacoes' => 'nullable|string|max:1000',
            'transportadora' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'cliente_id.required' => 'Cliente e obrigatorio',
            'itens.required' => 'Pedido deve conter pelo menos um item',
            'itens.min' => 'Pedido deve conter pelo menos um item',
        ];
    }
}
