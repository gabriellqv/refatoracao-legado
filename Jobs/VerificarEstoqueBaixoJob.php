<?php

namespace App\Jobs;

use App\Models\Produto;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class VerificarEstoqueBaixoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // job que roda diariamente - mas as vezes falha e ninguem percebe

    public function handle(): void
    {
        $produtos = Produto::whereRaw('estoque <= estoque_minimo')
            ->where('status', 'ativo')
            ->get();

        foreach ($produtos as $produto) {
            \DB::table('notificacoes')->insert([
                'tipo' => 'estoque',
                'titulo' => 'Alerta de Estoque Baixo',
                'mensagem' => "Produto {$produto->nome} (SKU: {$produto->sku}) esta com {$produto->estoque} unidades. Minimo: {$produto->estoque_minimo}",
                'canal' => 'sistema',
                'reference_id' => $produto->id,
                'reference_type' => 'produto',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
