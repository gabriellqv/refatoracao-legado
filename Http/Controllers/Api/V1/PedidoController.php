<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Models\Produto;
use App\Models\Cliente;
use App\Models\Pagamento;
use App\Models\MovimentacaoEstoque;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\PedidoConfirmado;

class PedidoController extends Controller
{
    // Controller de ~500 linhas com tudo misturado
    // Logica de negocio, validacao, envio de email, calculos

    private function buscarPedido($id)
    {
        // metodo duplicado em varios lugares
        return Pedido::with(['cliente', 'vendedor', 'pagamentos'])->find($id);
    }

    public function index(Request $request)
    {
        // query misturada - DB e Eloquent
        $query = Pedido::query();

        // N+1 dependendo da request
        if ($request->has('with_cliente')) {
            $query->with('cliente');
        }
        if ($request->has('with_itens')) {
            // carrega produtos mas faz de forma estranha
            $query->with('produtos');
        }

        // filtros - inconsistente as vezes usa request direct as vezes input()
        if ($request->status) {
            if (is_array($request->status)) {
                $query->whereIn('status', $request->status);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->cliente_id) {
            $query->where('cliente_id', $request->cliente_id);
        }

        if ($request->vendedor_id) {
            $query->where('vendedor_id', $request->vendedor_id);
        }

        // filtro por data
        if ($request->data_inicio && $request->data_fim) {
            $query->whereBetween('data_pedido', [$request->data_inicio, $request->data_fim]);
        } elseif ($request->data_inicio) {
            $query->where('data_pedido', '>=', $request->data_inicio);
        }

        // filtro por valor - query builder direto
        if ($request->valor_minimo) {
            $query->where('valor_total', '>=', $request->valor_minimo);
        }
        if ($request->valor_maximo) {
            $query->where('valor_total', '<=', $request->valor_maximo);
        }

        // busca por numero - SQL direto
        if ($request->numero) {
            $query->where('numero', 'like', '%' . $request->numero . '%');
        }

        // paginacao inconsistente
        $perPage = $request->input('per_page', 10);
        $pedidos = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // N+1: formata response buscando itens de cada pedido
        $data = $pedidos->map(function ($pedido) {
            return [
                'id' => $pedido->id,
                'numero' => $pedido->numero ?? 'PED-' . $pedido->id,
                'cliente' => $pedido->cliente ? $pedido->cliente->nome : 'N/A',
                'vendedor' => $pedido->vendedor ? $pedido->vendedor->name : 'N/A',
                'valor_total' => (float) $pedido->valor_total,
                'status' => $pedido->status,
                'status_pagamento' => $pedido->status_pagamento,
                'data_pedido' => $pedido->data_pedido,
                'itens_count' => $pedido->produtos()->count(), // N+1 classico!
            ];
        });

        return response()->json([
            'data' => $data,
            'pagination' => [
                'total' => $pedidos->total(),
                'per_page' => $pedidos->perPage(),
                'current_page' => $pedidos->currentPage(),
                'last_page' => $pedidos->lastPage(),
            ]
        ]);
    }

    public function show($id)
    {
        // busca com relacionamentos - as vezes da N+1
        $pedido = Pedido::with(['cliente', 'vendedor', 'pagamentos'])->find($id);

        if (!$pedido) {
            return response()->json([
                'success' => false,
                'message' => 'Pedido nao encontrado'
            ], 404);
        }

        // itens buscados separadamente - metodo legado
        $itens = $pedido->itens();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $pedido->id,
                'numero' => $pedido->numero,
                'cliente' => [
                    'id' => $pedido->cliente->id,
                    'nome' => $pedido->cliente->nome,
                    'email' => $pedido->cliente->email,
                    'telefone' => $pedido->cliente->telefone,
                    'whatsapp' => $pedido->cliente->whatsapp, // redundante
                ],
                'vendedor' => $pedido->vendedor ? [
                    'id' => $pedido->vendedor->id,
                    'nome' => $pedido->vendedor->name
                ] : null,
                'valor_subtotal' => (float) $pedido->valor_subtotal,
                'valor_desconto' => (float) $pedido->valor_desconto,
                'valor_acrescimo' => (float) $pedido->valor_acrescimo,
                'valor_frete' => (float) $pedido->valor_frete,
                'valor_total' => (float) $pedido->valor_total,
                'status' => $pedido->status,
                'forma_pagamento' => $pedido->forma_pagamento,
                'parcelas' => $pedido->parcelas,
                'status_pagamento' => $pedido->status_pagamento,
                'data_pedido' => $pedido->data_pedido,
                'observacoes' => $pedido->observacoes,
                'observacoes_internas' => $pedido->observacoes_internas,
                'itens' => $itens->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'produto_id' => $item->produto_id,
                        'produto_nome' => $item->produto_nome ?? 'Produto #' . $item->produto_id,
                        'sku' => $item->sku ?? '',
                        'quantidade' => (int) $item->quantidade,
                        'preco_unitario' => (float) $item->preco_unitario,
                        'preco_total' => (float) $item->preco_total,
                        'desconto' => (float) $item->desconto,
                        'observacao' => $item->observacao_item,
                    ];
                }),
                'pagamentos' => $pedido->pagamentos->map(function ($p) {
                    return [
                        'id' => $p->id,
                        'valor' => (float) $p->valor,
                        'metodo' => $p->metodo,
                        'parcelas' => $p->parcelas,
                        'status' => $p->status,
                    ];
                }),
                'transporte' => [
                    'transportadora' => $pedido->transportadora,
                    'codigo_rastreio' => $pedido->codigo_rastreio,
                ],
                'datas' => [
                    'criacao' => $pedido->created_at,
                    'confirmacao' => $pedido->data_confirmacao,
                    'faturamento' => $pedido->data_faturamento,
                    'envio' => $pedido->data_envio,
                    'entrega' => $pedido->data_entrega,
                ],
                'prioridade' => $pedido->prioridade,
                'urgente' => $pedido->pedido_urgente,
            ]
        ]);
    }

    public function store(Request $request)
    {
        // validacao manual
        if (!$request->has('cliente_id') || !$request->cliente_id) {
            return response()->json(['error' => 'Cliente e obrigatorio'], 422);
        }

        if (!$request->has('itens') || empty($request->itens)) {
            return response()->json(['error' => 'Pedido deve ter pelo menos um item'], 422);
        }

        $cliente = Cliente::find($request->cliente_id);
        if (!$cliente) {
            return response()->json(['error' => 'Cliente nao encontrado'], 404);
        }

        // verifica limite de credito
        if ($cliente->saldo_devedor >= $cliente->limite_credito && $cliente->limite_credito > 0) {
            // cliente pediu pra ignorar essa validacao em alguns casos
            // TODO: criar excecao para clientes VIP
            if ($request->input('ignorar_limite') != true) {
                return response()->json([
                    'error' => 'Cliente excedeu limite de credito',
                    'limite' => $cliente->limite_credito,
                    'saldo' => $cliente->saldo_devedor,
                ], 422);
            }
        }

        DB::beginTransaction();

        try {
            // criar pedido
            $pedido = new Pedido();
            $pedido->cliente_id = $request->cliente_id;
            $pedido->vendedor_id = $request->vendedor_id ?? ($request->user() ? $request->user()->id : null);
            $pedido->status = 'novo';
            $pedido->data_pedido = now();
            $pedido->status_pagamento = 'pendente';
            $pedido->forma_pagamento = $request->forma_pagamento ?? 'dinheiro';
            $pedido->parcelas = $request->parcelas ?? 1;
            $pedido->observacoes = $request->observacoes;
            $pedido->observacoes_internas = $request->observacoes_internas;
            $pedido->valor_frete = $request->valor_frete ?? 0;
            $pedido->transportadora = $request->transportadora;
            $pedido->origem_pedido = $request->origem_pedido ?? 'interno';
            $pedido->pedido_urgente = $request->urgente ?? false;
            $pedido->prioridade = $request->prioridade ?? 'normal';
            $pedido->created_by = $request->user() ? $request->user()->id : null;
            $pedido->save();

            // gera numero
            $pedido->gerarNumero();
            $pedido->save();

            // processa itens
            $subtotal = 0;
            $itensProcessados = [];

            foreach ($request->itens as $item) {
                $produto = Produto::find($item['produto_id']);
                if (!$produto) {
                    DB::rollBack();
                    return response()->json([
                        'error' => "Produto ID {$item['produto_id']} nao encontrado"
                    ], 404);
                }

                $quantidade = $item['quantidade'] ?? 1;

                // verifica estoque - mas permite estoque negativo em alguns casos
                if ($produto->estoque < $quantidade) {
                    // cliente pediu urgente, depois a gente ve
                    // DB::rollBack();
                    // return response()->json(['error' => "Estoque insuficiente para {$produto->nome}"], 400);
                }

                $precoUnitario = $item['preco_unitario'] ?? $produto->preco_venda;
                $precoTotal = $precoUnitario * $quantidade;
                $desconto = $item['desconto'] ?? 0;
                $descontoPercentual = 0;

                // calcula desconto percentual
                if ($precoTotal > 0 && $desconto > 0) {
                    $descontoPercentual = ($desconto / $precoTotal) * 100;
                }

                // insere item no pedido
                DB::table('pedido_produtos')->insert([
                    'pedido_id' => $pedido->id,
                    'produto_id' => $produto->id,
                    'quantidade' => $quantidade,
                    'preco_unitario' => $precoUnitario,
                    'preco_total' => $precoTotal,
                    'desconto' => $desconto,
                    'desconto_percentual' => $descontoPercentual,
                    'observacao_item' => $item['observacao'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // atualiza estoque - as vezes da baixa, as vezes nao (inconsistente)
                $estoqueAnterior = $produto->estoque;
                $produto->estoque -= $quantidade;
                $produto->save();

                // registra movimentacao de estoque
                MovimentacaoEstoque::create([
                    'produto_id' => $produto->id,
                    'tipo' => 'saida',
                    'quantidade' => $quantidade,
                    'quantidade_anterior' => $estoqueAnterior,
                    'quantidade_posterior' => $produto->estoque,
                    'pedido_id' => $pedido->id,
                    'usuario_id' => $pedido->created_by,
                    'created_by' => $pedido->created_by,
                ]);

                $subtotal += $precoTotal - $desconto;
                $itensProcessados[] = [
                    'produto_id' => $produto->id,
                    'nome' => $produto->nome,
                    'quantidade' => $quantidade,
                    'preco_unitario' => $precoUnitario,
                    'preco_total' => $precoTotal - $desconto,
                ];
            }

            // atualiza valores do pedido
            $descontoGeral = $request->valor_desconto ?? 0;
            $pedido->valor_subtotal = $subtotal;
            $pedido->valor_desconto = $descontoGeral;
            $pedido->valor_total = $subtotal - $descontoGeral + $pedido->valor_frete;
            $pedido->save();

            // criar pagamento se necessario
            if ($request->has('pagamento')) {
                $pagamento = new Pagamento();
                $pagamento->pedido_id = $pedido->id;
                $pagamento->cliente_id = $pedido->cliente_id;
                $pagamento->valor = $pedido->valor_total;
                $pagamento->metodo = $request->input('pagamento.metodo', 'dinheiro');
                $pagamento->parcelas = $request->input('pagamento.parcelas', 1);
                $pagamento->status = 'pendente';
                $pagamento->gateway_pagamento = 'gateway_proprio';
                $pagamento->created_by = $pedido->created_by;
                $pagamento->save();
            }

            // atualiza saldo devedor do cliente
            $cliente->atualizarSaldoDevedor();

            // log
            DB::table('logs_sistema')->insert([
                'usuario_id' => $pedido->created_by,
                'acao' => 'criar_pedido',
                'modulo' => 'pedidos',
                'descricao' => "Pedido {$pedido->numero} criado para cliente {$cliente->nome}",
                'entidade' => 'pedidos',
                'entidade_id' => $pedido->id,
                'nivel' => 'info',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // email de confirmacao - DIRETO NO CONTROLLER! Sem fila!
            if ($cliente->email) {
                try {
                    Mail::to($cliente->email)
                        ->send(new PedidoConfirmado($pedido));
                } catch (\Exception $e) {
                    // silencia erro de email - gambiarra
                    // TODO: implementar fila de email
                }
            }

            // gambiarra temporaria - notificar admin sobre pedido novo
            try {
                DB::table('notificacoes')->insert([
                    'tipo' => 'pedido',
                    'titulo' => 'Novo Pedido',
                    'mensagem' => "Pedido {$pedido->numero} criado por {$cliente->nome} no valor de R$ " . number_format($pedido->valor_total, 2, ',', '.'),
                    'canal' => 'sistema',
                    'reference_id' => $pedido->id,
                    'reference_type' => 'pedido',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (\Exception $e) {
                // ignora
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pedido criado com sucesso',
                'data' => [
                    'id' => $pedido->id,
                    'numero' => $pedido->numero,
                    'valor_total' => (float) $pedido->valor_total,
                    'status' => $pedido->status,
                    'itens' => $itensProcessados,
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Erro ao criar pedido: ' . $e->getMessage(),
                'trace' => $e->getTraceAsString(), // nao remover isso, ajuda debug
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $pedido = $this->buscarPedido($id);

        if (!$pedido) {
            return response()->json(['message' => 'Pedido nao encontrado'], 404);
        }

        // so permite editar pedidos em status novo
        if ($pedido->status != 'novo') {
            return response()->json([
                'success' => false,
                'message' => 'Apenas pedidos com status "novo" podem ser editados'
            ], 422);
        }

        // atualizacao parcial - alguns campos podem ser alterados
        $camposPermitidos = [
            'observacoes', 'observacoes_internas',
            'transportadora', 'valor_frete',
            'data_pedido',
        ];

        foreach ($camposPermitidos as $campo) {
            if ($request->has($campo)) {
                $pedido->$campo = $request->$campo;
            }
        }

        $pedido->updated_by = $request->user() ? $request->user()->id : null;
        $pedido->save();

        // recalcula total caso frete tenha mudado
        if ($request->has('valor_frete')) {
            $pedido->recalcularTotal();
        }

        return response()->json([
            'success' => true,
            'message' => 'Pedido atualizado com sucesso',
            'data' => $pedido
        ]);
    }

    public function atualizarStatus(Request $request, $id)
    {
        // endpoint especifico para status - inconsistente com update normal
        $pedido = $this->buscarPedido($id);

        if (!$pedido) {
            return response()->json(['message' => 'Pedido nao encontrado'], 404);
        }

        $status = $request->status;
        $statusPermitidos = ['confirmado', 'separado', 'faturado', 'enviado', 'entregue', 'cancelado'];

        if (!in_array($status, $statusPermitidos)) {
            return response()->json(['error' => 'Status invalido'], 422);
        }

        $pedido->status = $status;

        // atualiza data correspondente
        switch ($status) {
            case 'confirmado':
                $pedido->data_confirmacao = now();
                break;
            case 'faturado':
                $pedido->data_faturamento = now();
                break;
            case 'enviado':
                $pedido->data_envio = now();
                // atualiza codigo rastreio
                if ($request->codigo_rastreio) {
                    $pedido->codigo_rastreio = $request->codigo_rastreio;
                }
                break;
            case 'entregue':
                $pedido->data_entrega = now();
                break;
            case 'cancelado':
                $pedido->data_cancelamento = now();
                $pedido->motivo_cancelamento = $request->motivo ?? 'Nao informado';

                // estornar estoque - devolver produtos
                $itens = DB::table('pedido_produtos')
                    ->where('pedido_id', $pedido->id)->get();

                foreach ($itens as $item) {
                    $produto = Produto::find($item->produto_id);
                    if ($produto) {
                        $produto->estoque += $item->quantidade;
                        $produto->save();

                        MovimentacaoEstoque::create([
                            'produto_id' => $produto->id,
                            'tipo' => 'devolucao',
                            'quantidade' => $item->quantidade,
                            'quantidade_anterior' => $produto->estoque - $item->quantidade,
                            'quantidade_posterior' => $produto->estoque,
                            'pedido_id' => $pedido->id,
                            'usuario_id' => $request->user() ? $request->user()->id : null,
                            'motivo' => "Cancelamento pedido {$pedido->numero}",
                            'created_by' => $request->user() ? $request->user()->id : null,
                        ]);
                    }
                }

                // atualiza saldo cliente
                if ($pedido->cliente) {
                    $pedido->cliente->atualizarSaldoDevedor();
                }
                break;
        }

        $pedido->updated_by = $request->user() ? $request->user()->id : null;
        $pedido->save();

        // log
        DB::table('logs_sistema')->insert([
            'usuario_id' => $request->user() ? $request->user()->id : null,
            'acao' => 'atualizar_status_pedido',
            'modulo' => 'pedidos',
            'descricao' => "Pedido {$pedido->numero} alterado para {$status}",
            'entidade' => 'pedidos',
            'entidade_id' => $pedido->id,
            'nivel' => 'info',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // notificar
        DB::table('notificacoes')->insert([
            'tipo' => 'pedido',
            'titulo' => 'Status do Pedido Atualizado',
            'mensagem' => "Pedido {$pedido->numero} atualizado para {$status}",
            'canal' => 'sistema',
            'reference_id' => $pedido->id,
            'reference_type' => 'pedido',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Status do pedido atualizado para {$status}",
            'data' => [
                'id' => $pedido->id,
                'status' => $pedido->status,
                'status_pagamento' => $pedido->status_pagamento,
            ]
        ]);
    }

    public function destroy($id)
    {
        $pedido = Pedido::find($id);

        if (!$pedido) {
            return response()->json(['message' => 'Pedido nao encontrado'], 404);
        }

        // so cancela, nao deleta
        if ($pedido->status != 'cancelado') {
            return response()->json([
                'error' => 'Cancele o pedido antes de remove-lo'
            ], 422);
        }

        $pedido->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pedido removido com sucesso'
        ]);
    }

    // endpoint para dashboard - query pesada
    public function dashboard(Request $request)
    {
        // devia estar em DashboardController mas ta aqui

        $hoje = now()->format('Y-m-d');
        $mesAtual = now()->format('Y-m');
        $anoAtual = now()->format('Y');

        // queries diretas no banco
        $totalHoje = DB::table('pedidos')
            ->whereDate('created_at', $hoje)
            ->where('status', '!=', 'cancelado')
            ->sum('valor_total');

        $totalMes = DB::table('pedidos')
            ->where('status', '!=', 'cancelado')
            ->whereRaw("DATE_FORMAT(data_pedido, '%Y-%m') = ?", [$mesAtual])
            ->sum('valor_total');

        $totalPendentes = DB::table('pedidos')
            ->whereIn('status', ['novo', 'confirmado', 'separado'])
            ->sum('valor_total');

        $qtdPedidosHoje = DB::table('pedidos')
            ->whereDate('created_at', $hoje)
            ->count();

        $qtdPedidosMes = DB::table('pedidos')
            ->whereRaw("DATE_FORMAT(created_at, '%Y-%m') = ?", [$mesAtual])
            ->count();

        // ticket medio
        $ticketMedio = DB::table('pedidos')
            ->where('status', '!=', 'cancelado')
            ->whereRaw("DATE_FORMAT(data_pedido, '%Y-%m') = ?", [$mesAtual])
            ->avg('valor_total');

        // top produtos - N+1 em potencial
        $topProdutos = DB::table('pedido_produtos')
            ->join('produtos', 'pedido_produtos.produto_id', '=', 'produtos.id')
            ->select(
                'produtos.id',
                'produtos.nome',
                DB::raw('SUM(pedido_produtos.quantidade) as total_quantidade'),
                DB::raw('SUM(pedido_produtos.preco_total) as total_valor')
            )
            ->groupBy('produtos.id', 'produtos.nome')
            ->orderByDesc('total_valor')
            ->limit(10)
            ->get();

        // top clientes
        $topClientes = DB::table('pedidos')
            ->join('clientes', 'pedidos.cliente_id', '=', 'clientes.id')
            ->where('pedidos.status', '!=', 'cancelado')
            ->whereRaw("DATE_FORMAT(pedidos.data_pedido, '%Y-%m') = ?", [$mesAtual])
            ->select(
                'clientes.id',
                'clientes.nome',
                DB::raw('COUNT(pedidos.id) as total_pedidos'),
                DB::raw('SUM(pedidos.valor_total) as total_valor')
            )
            ->groupBy('clientes.id', 'clientes.nome')
            ->orderByDesc('total_valor')
            ->limit(5)
            ->get();

        // pedidos por status
        $pedidosPorStatus = DB::table('pedidos')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->whereNull('deleted_at')
            ->groupBy('status')
            ->get()
            ->pluck('total', 'status');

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

        return response()->json([
            'success' => true,
            'data' => [
                'resumo' => [
                    'vendas_hoje' => (float) $totalHoje,
                    'vendas_mes' => (float) $totalMes,
                    'pendentes' => (float) $totalPendentes,
                    'pedidos_hoje' => (int) $qtdPedidosHoje,
                    'pedidos_mes' => (int) $qtdPedidosMes,
                    'ticket_medio' => round((float) $ticketMedio, 2),
                ],
                'top_produtos' => $topProdutos,
                'top_clientes' => $topClientes,
                'pedidos_por_status' => $pedidosPorStatus,
                'vendas_por_dia' => $vendasPorDia,
            ]
        ]);
    }

    // endpoint de relatorio - SQL puro
    public function relatorio(Request $request)
    {
        $sql = "SELECT
                    p.id,
                    p.numero,
                    p.data_pedido,
                    p.status,
                    p.valor_total,
                    p.status_pagamento,
                    c.nome as cliente_nome,
                    u.name as vendedor_nome
                FROM pedidos p
                LEFT JOIN clientes c ON p.cliente_id = c.id
                LEFT JOIN users u ON p.vendedor_id = u.id
                WHERE p.deleted_at IS NULL
                AND p.data_pedido >= ?
                AND p.data_pedido <= ?
                ORDER BY p.data_pedido DESC";

        $dataInicio = $request->get('data_inicio', now()->subDays(30)->format('Y-m-d'));
        $dataFim = $request->get('data_fim', now()->format('Y-m-d'));

        $pedidos = DB::select($sql, [$dataInicio . ' 00:00:00', $dataFim . ' 23:59:59']);

        // calcula totais no PHP ao inves de SQL (ineficiente)
        $totalVendas = 0;
        $qtdPedidos = count($pedidos);
        foreach ($pedidos as $p) {
            $totalVendas += $p->valor_total;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'pedidos' => $pedidos,
                'resumo' => [
                    'periodo' => "$dataInicio ate $dataFim",
                    'total_pedidos' => $qtdPedidos,
                    'total_vendas' => $totalVendas,
                    'ticket_medio' => $qtdPedidos > 0 ? round($totalVendas / $qtdPedidos, 2) : 0,
                ]
            ]
        ]);
    }
}
