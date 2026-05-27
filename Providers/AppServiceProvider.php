<?php

namespace App\Providers;

use App\Models\Configuracao;
use App\Models\Produto;
use App\Models\Pedido;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // bindings avulsos - alguns funcionam, outros nao
        $this->app->bind(
            \App\Repositories\ProdutoRepository::class,
            \App\Repositories\ProdutoRepository::class
        );

        // singleton de configuracao que ninguem usa
        $this->app->singleton('config-sistema', function () {
            return Configuracao::all()->pluck('valor', 'chave');
        });
    }

    public function boot(): void
    {
        // Schema::defaultStringLength(191); // comentado, as vezes da erro no MySQL antigo

        // observer que foi removido mas o codigo ficou
        // Produto::observe(\App\Observers\ProdutoObserver::class);
    }
}
