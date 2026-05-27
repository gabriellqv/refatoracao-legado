<?php

namespace App\Jobs;

use App\Mail\PedidoConfirmado;
use App\Models\Pedido;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class EnviarEmailPedidoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $pedido;
    public $tries = 3;

    public function __construct(Pedido $pedido)
    {
        $this->pedido = $pedido;
    }

    public function handle(): void
    {
        // job implementado mas quase nunca usado
        // a maioria dos lugares envia email direto no controller
        try {
            if ($this->pedido->cliente && $this->pedido->cliente->email) {
                Mail::to($this->pedido->cliente->email)
                    ->send(new PedidoConfirmado($this->pedido));
            }
        } catch (\Exception $e) {
            // log de erro - mas nao faz nada util
            \Log::error('Erro ao enviar email do pedido: ' . $e->getMessage());
        }
    }
}
