<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        \App\Events\PedidoCriado::class => [
            \App\Listeners\EnviarNotificacaoPedidoCriado::class,
        ],
        // PedidoStatusAtualizado sem listener - esqueceram de registrar
    ];

    public function boot(): void
    {
        // eventos mal registrados - alguns funcionam, outros nao
    }
}
