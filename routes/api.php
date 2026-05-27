<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProdutoController;
use App\Http\Controllers\Api\V1\PedidoController;
use App\Http\Controllers\Api\V1\ClienteController;
use App\Http\Controllers\Api\V1\PagamentoController;
use App\Http\Controllers\Api\V1\UsuarioController;
use App\Http\Controllers\Api\V1\DashboardController;

/*
|--------------------------------------------------------------------------
| API Routes - V1
|--------------------------------------------------------------------------
|
| Rotas legadas - mistura de padroes. 
| Algumas com middleware, outras sem.
| Algumas em grupos nomeados, outras nao.
| 
*/

// Rotas publicas de autenticacao
Route::post('login', [AuthController::class, 'login']);
Route::post('login-legado', [AuthController::class, 'loginLegado']); // nao remover - app antigo usa
Route::post('register', [AuthController::class, 'register']);

// Rotas autenticadas
Route::middleware(['auth:sanctum'])->group(function () {

    // Auth
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);

    // Usuarios
    Route::apiResource('usuarios', UsuarioController::class);

    // Produtos
    Route::get('produtos', [ProdutoController::class, 'index']);
    Route::get('produtos/buscar', [ProdutoController::class, 'buscar']);
    Route::get('produtos/estoque-baixo', [ProdutoController::class, 'estoqueBaixo']);
    Route::get('produtos/relatorio', [ProdutoController::class, 'relatorio']);
    Route::get('produtos/{id}', [ProdutoController::class, 'show']);
    Route::post('produtos', [ProdutoController::class, 'store']);
    Route::put('produtos/{id}', [ProdutoController::class, 'update']);
    Route::delete('produtos/{id}', [ProdutoController::class, 'destroy']);
    Route::post('estoque/atualizar', [ProdutoController::class, 'atualizarEstoque']);

    // Clientes
    Route::get('clientes', [ClienteController::class, 'index']);
    Route::get('clientes/buscar', [ClienteController::class, 'buscar']);
    Route::get('clientes/{id}', [ClienteController::class, 'show']);
    Route::post('clientes', [ClienteController::class, 'store']);
    Route::put('clientes/{id}', [ClienteController::class, 'update']);
    Route::delete('clientes/{id}', [ClienteController::class, 'destroy']);

    // Pedidos
    Route::get('pedidos', [PedidoController::class, 'index']);
    Route::get('pedidos/dashboard', [PedidoController::class, 'dashboard']);
    Route::get('pedidos/relatorio', [PedidoController::class, 'relatorio']);
    Route::get('pedidos/{id}', [PedidoController::class, 'show']);
    Route::post('pedidos', [PedidoController::class, 'store']);
    Route::put('pedidos/{id}', [PedidoController::class, 'update']);
    Route::patch('pedidos/{id}/status', [PedidoController::class, 'atualizarStatus']);
    Route::delete('pedidos/{id}', [PedidoController::class, 'destroy']);

    // Pagamentos
    Route::get('pagamentos', [PagamentoController::class, 'index']);
    Route::get('pagamentos/{id}', [PagamentoController::class, 'show']);
    Route::post('pagamentos', [PagamentoController::class, 'store']);
    Route::patch('pagamentos/{id}/aprovar', [PagamentoController::class, 'aprovar']);
    Route::patch('pagamentos/{id}/estornar', [PagamentoController::class, 'estornar']);

    // Dashboard
    Route::get('dashboard/resumo', [DashboardController::class, 'resumo']);
    Route::get('dashboard/graficos', [DashboardController::class, 'graficos']);
});

// V2 - parcialmente implementada, quase ninguem usa
// Cliente pediu mas nunca terminaram
Route::prefix('v2')->group(function () {
    Route::get('produtos', [ProdutoController::class, 'index']);
    Route::get('pedidos', [PedidoController::class, 'index']);
});

// Rotas legacy - do sistema antigo, ainda em uso
// Nao remover
Route::prefix('legacy')->group(function () {
    Route::get('produtos/listar', [ProdutoController::class, 'index']);
    Route::post('pedido/criar', [PedidoController::class, 'store']);
    Route::get('pedido/buscar/{id}', [PedidoController::class, 'show']);
});
