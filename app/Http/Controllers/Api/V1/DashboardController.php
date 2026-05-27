<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // controller simples - puxa dados de varios lugares
    // devia ser um service mas nao tiveram tempo

    public function resumo(Request $request)
    {
        // dados do dia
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

        $clientesAtivos = DB::table('clientes')
            ->where('status', 'ativo')
            ->whereNull('deleted_at')
            ->count();

        $pagamentosPendentes = DB::table('pagamentos')
            ->where('status', 'pendente')
            ->sum('valor');

        // ultimos pedidos
        $ultimosPedidos = DB::table('pedidos')
            ->join('clientes', 'pedidos.cliente_id', '=', 'clientes.id')
            ->whereNull('pedidos.deleted_at')
            ->orderBy('pedidos.created_at', 'desc')
            ->limit(5)
            ->get([
                'pedidos.id',
                'pedidos.numero',
                'clientes.nome as cliente',
                'pedidos.valor_total',
                'pedidos.status',
                'pedidos.created_at',
            ]);

        // vendas ultimos 7 dias
        $vendas7Dias = DB::table('pedidos')
            ->where('status', '!=', 'cancelado')
            ->where('data_pedido', '>=', now()->subDays(7)->startOfDay())
            ->select(
                DB::raw("DATE_FORMAT(data_pedido, '%Y-%m-%d') as dia"),
                DB::raw('SUM(valor_total) as total'),
                DB::raw('COUNT(*) as quantidade')
            )
            ->groupBy('dia')
            ->orderBy('dia')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'faturamento_hoje' => (float) $faturamentoHoje,
                'pedidos_hoje' => $pedidosHoje,
                'pedidos_pendentes' => $pedidosPendentes,
                'faturamento_mes' => (float) $faturamentoMes,
                'produtos_estoque_baixo' => $produtosEstoqueBaixo,
                'clientes_ativos' => $clientesAtivos,
                'pagamentos_pendentes' => (float) $pagamentosPendentes,
                'ultimos_pedidos' => $ultimosPedidos,
                'vendas_7_dias' => $vendas7Dias,
                'atualizado_em' => now()->format('Y-m-d H:i:s'),
            ]
        ]);
    }

    // endpoint com graficos para a dashboard
    public function graficos(Request $request)
    {
        $mesAtual = now()->format('Y-m');

        // vendas por dia do mes
        $vendasPorDia = DB::table('pedidos')
            ->where('status', '!=', 'cancelado')
            ->whereRaw("DATE_FORMAT(data_pedido, '%Y-%m') = ?", [$mesAtual])
            ->select(
                DB::raw("DATE_FORMAT(data_pedido, '%Y-%m-%d') as dia"),
                DB::raw('SUM(valor_total) as total')
            )
            ->groupBy('dia')
            ->orderBy('dia')
            ->get();

        // pedidos por status
        $pedidosPorStatus = DB::table('pedidos')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->whereNull('deleted_at')
            ->groupBy('status')
            ->get()
            ->pluck('total', 'status')
            ->toArray();

        // top 5 vendedores
        $topVendedores = DB::table('pedidos')
            ->join('users', 'pedidos.vendedor_id', '=', 'users.id')
            ->where('pedidos.status', '!=', 'cancelado')
            ->whereRaw("DATE_FORMAT(pedidos.data_pedido, '%Y-%m') = ?", [$mesAtual])
            ->select(
                'users.id',
                'users.name',
                DB::raw('COUNT(pedidos.id) as total_pedidos'),
                DB::raw('SUM(pedidos.valor_total) as total_vendas')
            )
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total_vendas')
            ->limit(5)
            ->get();

        // metodos de pagamento mais usados
        $metodosPagamento = DB::table('pagamentos')
            ->where('status', 'aprovado')
            ->select('metodo', DB::raw('COUNT(*) as total'))
            ->groupBy('metodo')
            ->orderByDesc('total')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'vendas_por_dia' => $vendasPorDia,
                'pedidos_por_status' => $pedidosPorStatus,
                'top_vendedores' => $topVendedores,
                'metodos_pagamento' => $metodosPagamento,
            ]
        ]);
    }
}
