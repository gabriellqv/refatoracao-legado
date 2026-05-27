<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [];

    public function boot(): void
    {
        // gates definidos de qualquer jeito - alguns vendedores usam, outros nao
        Gate::define('admin', function ($user) {
            return $user->is_admin || $user->role == 'admin';
        });

        Gate::define('gerente', function ($user) {
            return $user->role == 'gerente' || $user->is_admin;
        });

        // gate que ninguem configurou direito
        Gate::define('vendedor', function ($user) {
            return in_array($user->role, ['vendedor', 'gerente', 'admin']);
        });
    }
}
