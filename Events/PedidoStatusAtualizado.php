<?php

namespace App\Events;

use App\Models\Pedido;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PedidoStatusAtualizado
{
    use Dispatchable, SerializesModels;

    public $pedido;
    public $statusAnterior;

    public function __construct(Pedido $pedido, string $statusAnterior)
    {
        $this->pedido = $pedido;
        $this->statusAnterior = $statusAnterior;
    }
}
