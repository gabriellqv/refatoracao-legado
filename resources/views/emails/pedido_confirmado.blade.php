<!DOCTYPE html>
<html>
<body>
    <h2>Pedido Confirmado #{{ $pedido->numero }}</h2>
    <p>Ola, {{ $pedido->cliente->nome ?? 'Cliente' }}!</p>
    <p>Seu pedido foi registrado com sucesso.</p>
    
    <h3>Resumo do Pedido</h3>
    <p><strong>Numero:</strong> {{ $pedido->numero }}</p>
    <p><strong>Data:</strong> {{ $pedido->data_pedido ? $pedido->data_pedido->format('d/m/Y H:i') : '' }}</p>
    <p><strong>Valor Total:</strong> R$ {{ number_format($pedido->valor_total, 2, ',', '.') }}</p>
    <p><strong>Status:</strong> {{ $pedido->status }}</p>
    <p><strong>Forma de Pagamento:</strong> {{ $pedido->forma_pagamento }}</p>
    
    <p>Atenciosamente,<br>Equipe ERP Legado</p>
</body>
</html>
