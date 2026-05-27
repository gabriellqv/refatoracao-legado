<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // dashboard web - mesmas queries pesadas da API
        $hoje = now()->format('Y-m-d');

        $faturamentoHoje = DB::table('pedidos')
            ->whereDate('data_pedido', $hoje)
            ->where('status', '!=', 'cancelado')
            ->sum('valor_total');

        $pedidosHoje = DB::table('pedidos')
            ->whereDate('data_pedido', $hoje)
            ->count();

        $pedidosPendentes = DB::table('pedidos')
            ->whereIn('status', ['novo', 'confirmado', 'separado'])
            ->count();

        $faturamentoMes = DB::table('pedidos')
            ->where('status', '!=', 'cancelado')
            ->whereRaw("DATE_FORMAT(data_pedido, '%Y-%m') = ?", [now()->format('Y-m')])
            ->sum('valor_total');

        $produtosEstoqueBaixo = DB::table('produtos')
            ->whereRaw('estoque <= estoque_minimo')
            ->where('status', 'ativo')
            ->count();

        $ultimosPedidos = DB::table('pedidos')
            ->join('clientes', 'pedidos.cliente_id', '=', 'clientes.id')
            ->whereNull('pedidos.deleted_at')
            ->orderBy('pedidos.created_at', 'desc')
            ->limit(10)
            ->get([
                'pedidos.id',
                'pedidos.numero',
                'clientes.nome as cliente',
                'pedidos.valor_total',
                'pedidos.status',
                'pedidos.created_at',
            ]);

        $produtosBaixo = DB::table('produtos')
            ->whereRaw('estoque <= estoque_minimo')
            ->where('status', 'ativo')
            ->orderBy('estoque', 'asc')
            ->limit(5)
            ->get(['id', 'nome', 'sku', 'estoque', 'estoque_minimo']);

        return view('dashboard.index', compact(
            'faturamentoHoje',
            'pedidosHoje',
            'pedidosPendentes',
            'faturamentoMes',
            'produtosEstoqueBaixo',
            'ultimosPedidos',
            'produtosBaixo'
        ));
    }
}
