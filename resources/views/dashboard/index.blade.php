<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ERP Legado - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f5f5; font-size: 14px; }
        .navbar { background: #2c3e50; }
        .navbar-brand { color: #ecf0f1 !important; font-weight: bold; }
        .sidebar { background: #34495e; min-height: calc(100vh - 56px); padding-top: 20px; }
        .sidebar a { color: #bdc3c7; display: block; padding: 10px 20px; text-decoration: none; }
        .sidebar a:hover { background: #2c3e50; color: #fff; }
        .card-stats { border-left: 4px solid #3498db; }
        .card-stats.pendentes { border-left-color: #e74c3c; }
        .card-stats.estoque { border-left-color: #f39c12; }
        .card-stats.faturamento { border-left-color: #27ae60; }
        .badge-status { font-size: 11px; }
        .table td { font-size: 13px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark">
        <div class="container-fluid">
            <span class="navbar-brand">ERP Legado v1.7.3</span>
            <div class="d-flex">
                <span class="text-light me-3">Usuario logado</span>
                <a href="#" class="text-light">Sair</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 sidebar d-none d-md-block">
                <a href="#">Dashboard</a>
                <a href="#">Pedidos</a>
                <a href="#">Produtos</a>
                <a href="#">Clientes</a>
                <a href="#">Estoque</a>
                <a href="#">Pagamentos</a>
                <a href="#">Relatorios</a>
                <a href="#">Usuarios</a>
                <a href="#">Configuracoes</a>
            </div>

            <div class="col-md-10 p-4">
                <h4 class="mb-4">Dashboard</h4>

                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card card-stats faturamento">
                            <div class="card-body">
                                <small class="text-muted">Faturamento Hoje</small>
                                <h5 class="mt-1">R$ {{ number_format($faturamentoHoje, 2, ',', '.') }}</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stats">
                            <div class="card-body">
                                <small class="text-muted">Pedidos Hoje</small>
                                <h5 class="mt-1">{{ $pedidosHoje }}</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stats pendentes">
                            <div class="card-body">
                                <small class="text-muted">Pedidos Pendentes</small>
                                <h5 class="mt-1">{{ $pedidosPendentes }}</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stats estoque">
                            <div class="card-body">
                                <small class="text-muted">Estoque Baixo</small>
                                <h5 class="mt-1">{{ $produtosEstoqueBaixo }}</h5>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12 mb-4">
                        <div class="card">
                            <div class="card-header">Faturamento do Mes</div>
                            <div class="card-body">
                                <h3 class="text-success">R$ {{ number_format($faturamentoMes, 2, ',', '.') }}</h3>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">Ultimos Pedidos</div>
                            <div class="card-body p-0">
                                <table class="table table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th>Numero</th>
                                            <th>Cliente</th>
                                            <th>Valor</th>
                                            <th>Status</th>
                                            <th>Data</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($ultimosPedidos as $pedido)
                                        <tr>
                                            <td>{{ $pedido->numero }}</td>
                                            <td>{{ $pedido->cliente }}</td>
                                            <td>R$ {{ number_format($pedido->valor_total, 2, ',', '.') }}</td>
                                            <td>
                                                <span class="badge bg-{{ $pedido->status == 'entregue' ? 'success' : ($pedido->status == 'cancelado' ? 'danger' : 'warning') }} badge-status">
                                                    {{ $pedido->status }}
                                                </span>
                                            </td>
                                            <td>{{ date('d/m/Y', strtotime($pedido->created_at)) }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header bg-warning text-dark">Produtos com Estoque Baixo</div>
                            <div class="card-body p-0">
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Produto</th>
                                            <th>Estoque</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($produtosBaixo as $produto)
                                        <tr>
                                            <td>{{ $produto->nome }}</td>
                                            <td>
                                                <span class="text-danger">
                                                    {{ $produto->estoque }} / {{ $produto->estoque_minimo }}
                                                </span>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
