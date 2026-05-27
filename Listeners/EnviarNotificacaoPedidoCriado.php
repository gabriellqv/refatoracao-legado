<?php

namespace App\Listeners;

use App\Events\PedidoCriado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class EnviarNotificacaoPedidoCriado
{
    // listener registrado mas nem sempre executado
    // as vezes o evento nao dispara por dependencia circular

    public function handle(PedidoCriado $event): void
    {
        $pedido = $event->pedido;

        // notificacao no sistema
        DB::table('notificacoes')->insert([
            'tipo' => 'pedido',
            'titulo' => 'Novo Pedido Recebido',
            'mensagem' => "Pedido #{$pedido->numero} criado. Valor: R$ " . number_format($pedido->valor_total, 2, ',', '.'),
            'canal' => 'sistema',
            'reference_id' => $pedido->id,
            'reference_type' => 'pedido',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
