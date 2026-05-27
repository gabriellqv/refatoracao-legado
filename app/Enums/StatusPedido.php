<?php

namespace App\Enums;

// Enum criado depois - nem todo lugar usa
// Muitos lugares ainda usam strings direto

enum StatusPedido: string
{
    case NOVO = 'novo';
    case CONFIRMADO = 'confirmado';
    case SEPARADO = 'separado';
    case FATURADO = 'faturado';
    case ENVIADO = 'enviado';
    case ENTREGUE = 'entregue';
    case CANCELADO = 'cancelado';
}
