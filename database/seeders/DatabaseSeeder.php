<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Usuarios
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Admin Sistema',
            'email' => 'admin@empresa.com.br',
            'password' => Hash::make('12345678'),
            'cpf' => '000.000.000-00',
            'telefone' => '(11) 99999-0000',
            'celular' => '(11) 99999-0000',
            'role' => 'admin',
            'is_admin' => true,
            'ativo' => true,
            'cidade' => 'Sao Paulo',
            'estado' => 'SP',
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $vendedor1Id = DB::table('users')->insertGetId([
            'name' => 'Carlos Silva',
            'email' => 'carlos@empresa.com.br',
            'password' => Hash::make('12345678'),
            'cpf' => '111.111.111-11',
            'telefone' => '(11) 98888-1111',
            'celular' => '(11) 98888-1111',
            'role' => 'vendedor',
            'is_admin' => false,
            'ativo' => true,
            'cidade' => 'Sao Paulo',
            'estado' => 'SP',
            'created_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $vendedor2Id = DB::table('users')->insertGetId([
            'name' => 'Ana Oliveira',
            'email' => 'ana@empresa.com.br',
            'password' => Hash::make('12345678'),
            'cpf' => '222.222.222-22',
            'telefone' => '(21) 97777-2222',
            'celular' => '(21) 97777-2222',
            'role' => 'vendedor',
            'is_admin' => false,
            'ativo' => true,
            'cidade' => 'Rio de Janeiro',
            'estado' => 'RJ',
            'created_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $gerenteId = DB::table('users')->insertGetId([
            'name' => 'Pedro Santos',
            'email' => 'pedro@empresa.com.br',
            'password' => Hash::make('12345678'),
            'cpf' => '333.333.333-33',
            'telefone' => '(31) 96666-3333',
            'celular' => '(31) 96666-3333',
            'role' => 'gerente',
            'is_admin' => false,
            'ativo' => true,
            'cidade' => 'Belo Horizonte',
            'estado' => 'MG',
            'created_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $operadorId = DB::table('users')->insertGetId([
            'name' => 'Marina Costa',
            'email' => 'marina@empresa.com.br',
            'password' => Hash::make('12345678'),
            'cpf' => '444.444.444-44',
            'telefone' => '(41) 95555-4444',
            'celular' => '(41) 95555-4444',
            'role' => 'operador',
            'is_admin' => false,
            'ativo' => true,
            'cidade' => 'Curitiba',
            'estado' => 'PR',
            'created_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Categorias
        $catEletronicosId = DB::table('categorias')->insertGetId([
            'nome' => 'Eletronicos',
            'descricao' => 'Produtos eletronicos em geral',
            'ativo' => true,
            'ordem' => 1,
            'created_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $catInformaticaId = DB::table('categorias')->insertGetId([
            'nome' => 'Informatica',
            'descricao' => 'Equipamentos de informatica',
            'ativo' => true,
            'ordem' => 2,
            'categoria_pai_id' => $catEletronicosId,
            'created_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $catEscritorioId = DB::table('categorias')->insertGetId([
            'nome' => 'Escritorio',
            'descricao' => 'Materiais de escritorio',
            'ativo' => true,
            'ordem' => 3,
            'created_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $catAlimentosId = DB::table('categorias')->insertGetId([
            'nome' => 'Alimentos',
            'descricao' => 'Produtos alimenticios',
            'ativo' => true,
            'ordem' => 4,
            'created_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $catLimpezaId = DB::table('categorias')->insertGetId([
            'nome' => 'Limpeza',
            'descricao' => 'Produtos de limpeza',
            'ativo' => true,
            'ordem' => 5,
            'created_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Produtos
        $produtos = [
            [
                'nome' => 'Notebook Dell Inspiron 15',
                'sku' => 'NOTE-DELL-001',
                'preco_custo' => 2500.00,
                'preco_venda' => 3899.00,
                'preco_atacado' => 3500.00,
                'margem_lucro' => 55.96,
                'estoque' => 25,
                'estoque_minimo' => 5,
                'unidade' => 'UN',
                'categoria_id' => $catInformaticaId,
                'codigo_barras' => '7891234567890',
                'status' => 'ativo',
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Monitor LG 24 Polegadas',
                'sku' => 'MON-LG-24',
                'preco_custo' => 680.00,
                'preco_venda' => 999.00,
                'preco_atacado' => 899.00,
                'margem_lucro' => 46.91,
                'estoque' => 40,
                'estoque_minimo' => 10,
                'unidade' => 'UN',
                'categoria_id' => $catInformaticaId,
                'codigo_barras' => '7899876543210',
                'status' => 'ativo',
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Teclado Mecanico RGB',
                'sku' => 'TEC-MEC-001',
                'preco_custo' => 150.00,
                'preco_venda' => 299.00,
                'preco_atacado' => 250.00,
                'margem_lucro' => 99.33,
                'estoque' => 3,
                'estoque_minimo' => 10,
                'unidade' => 'UN',
                'categoria_id' => $catInformaticaId,
                'codigo_barras' => '7891122334455',
                'status' => 'ativo',
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Mouse Sem Fio Logitech',
                'sku' => 'MOU-LOG-001',
                'preco_custo' => 45.00,
                'preco_venda' => 89.90,
                'preco_atacado' => 75.00,
                'margem_lucro' => 99.78,
                'estoque' => 100,
                'estoque_minimo' => 20,
                'unidade' => 'UN',
                'categoria_id' => $catInformaticaId,
                'codigo_barras' => '7895566778899',
                'status' => 'ativo',
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Impressora Multifuncional HP',
                'sku' => 'IMP-HP-001',
                'preco_custo' => 780.00,
                'preco_venda' => 1299.00,
                'preco_atacado' => 1100.00,
                'margem_lucro' => 66.54,
                'estoque' => 12,
                'estoque_minimo' => 5,
                'unidade' => 'UN',
                'categoria_id' => $catInformaticaId,
                'codigo_barras' => '7892233445566',
                'status' => 'ativo',
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Papel A4 500 Folhas',
                'sku' => 'PAP-A4-500',
                'preco_custo' => 12.50,
                'preco_venda' => 24.90,
                'preco_atacado' => 19.90,
                'margem_lucro' => 99.20,
                'estoque' => 200,
                'estoque_minimo' => 50,
                'unidade' => 'PCT',
                'categoria_id' => $catEscritorioId,
                'codigo_barras' => '7893344556677',
                'status' => 'ativo',
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Caneta Esferografica Azul CX50',
                'sku' => 'CAN-AZU-CX50',
                'preco_custo' => 25.00,
                'preco_venda' => 49.90,
                'preco_atacado' => 39.90,
                'margem_lucro' => 99.60,
                'estoque' => 150,
                'estoque_minimo' => 30,
                'unidade' => 'CX',
                'categoria_id' => $catEscritorioId,
                'codigo_barras' => '7894455667788',
                'status' => 'ativo',
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Cafe Torrado 500g',
                'sku' => 'CAFE-500',
                'preco_custo' => 8.50,
                'preco_venda' => 16.90,
                'preco_atacado' => 13.90,
                'margem_lucro' => 98.82,
                'estoque' => 2,
                'estoque_minimo' => 20,
                'unidade' => 'UN',
                'categoria_id' => $catAlimentosId,
                'codigo_barras' => '7895566778899',
                'status' => 'ativo',
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Detergente Liquido 5L',
                'sku' => 'DET-LIQ-5L',
                'preco_custo' => 3.80,
                'preco_venda' => 8.90,
                'preco_atacado' => 6.90,
                'margem_lucro' => 134.21,
                'estoque' => 80,
                'estoque_minimo' => 15,
                'unidade' => 'UN',
                'categoria_id' => $catLimpezaId,
                'codigo_barras' => '7896677889900',
                'status' => 'ativo',
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Smartphone Samsung A54',
                'sku' => 'CEL-SAM-A54',
                'preco_custo' => 1200.00,
                'preco_venda' => 1899.00,
                'preco_atacado' => 1650.00,
                'margem_lucro' => 58.25,
                'estoque' => 18,
                'estoque_minimo' => 5,
                'unidade' => 'UN',
                'categoria_id' => $catEletronicosId,
                'codigo_barras' => '7897788990011',
                'status' => 'ativo',
                'created_by' => $adminId,
            ],
        ];

        foreach ($produtos as $produto) {
            $produto['created_at'] = now();
            $produto['updated_at'] = now();
            DB::table('produtos')->insert($produto);
        }

        // Clientes
        $clientes = [
            [
                'nome' => 'Empresa ABC Ltda',
                'razao_social' => 'ABC Comercio e Servicos Ltda',
                'tipo' => 'PJ',
                'cpf_cnpj' => '12.345.678/0001-90',
                'email' => 'contato@empresaabc.com.br',
                'telefone' => '(11) 3333-4444',
                'whatsapp' => '(11) 99999-5555',
                'endereco' => 'Rua das Flores, 123',
                'cidade' => 'Sao Paulo',
                'estado' => 'SP',
                'cep' => '01234-567',
                'limite_credito' => 10000.00,
                'status' => 'ativo',
                'vendedor_id' => $vendedor1Id,
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Joao da Silva',
                'tipo' => 'PF',
                'cpf_cnpj' => '123.456.789-00',
                'email' => 'joao.silva@email.com',
                'telefone' => '(11) 4444-5555',
                'whatsapp' => '(11) 98888-6666',
                'endereco' => 'Av Paulista, 1000, Apto 45',
                'cidade' => 'Sao Paulo',
                'estado' => 'SP',
                'cep' => '01310-100',
                'limite_credito' => 2000.00,
                'status' => 'ativo',
                'vendedor_id' => $vendedor1Id,
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Maria Oliveira ME',
                'razao_social' => 'Maria Oliveira Comercio ME',
                'tipo' => 'PJ',
                'cpf_cnpj' => '98.765.432/0001-10',
                'email' => 'maria@oliveiracomercio.com.br',
                'telefone' => '(21) 2222-3333',
                'whatsapp' => '(21) 97777-4444',
                'endereco' => 'Rua do Comercio, 500',
                'cidade' => 'Rio de Janeiro',
                'estado' => 'RJ',
                'cep' => '20040-000',
                'limite_credito' => 5000.00,
                'status' => 'ativo',
                'vendedor_id' => $vendedor2Id,
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Jose Pereira',
                'tipo' => 'PF',
                'cpf_cnpj' => '987.654.321-00',
                'email' => 'jose.pereira@email.com',
                'telefone' => '(31) 3333-4444',
                'whatsapp' => '(31) 96666-5555',
                'cidade' => 'Belo Horizonte',
                'estado' => 'MG',
                'limite_credito' => 1500.00,
                'status' => 'ativo',
                'vendedor_id' => $vendedor2Id,
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Tech Solutions SA',
                'razao_social' => 'Tech Solutions Tecnologia SA',
                'tipo' => 'PJ',
                'cpf_cnpj' => '45.678.901/0001-23',
                'email' => 'comercial@techsolutions.com.br',
                'telefone' => '(41) 5555-6666',
                'whatsapp' => '(41) 95555-7777',
                'cidade' => 'Curitiba',
                'estado' => 'PR',
                'limite_credito' => 20000.00,
                'status' => 'ativo',
                'vendedor_id' => $vendedor1Id,
                'created_by' => $adminId,
            ],
            [
                'nome' => 'Cliente Inativo Ltda',
                'razao_social' => 'Cliente Inativo Servicos Ltda',
                'tipo' => 'PJ',
                'cpf_cnpj' => '11.222.333/0001-44',
                'email' => 'inativo@cliente.com.br',
                'status' => 'inativo',
                'vendedor_id' => $vendedor2Id,
                'created_by' => $adminId,
            ],
        ];

        foreach ($clientes as $cliente) {
            $cliente['created_at'] = now();
            $cliente['updated_at'] = now();
            DB::table('clientes')->insert($cliente);
        }

        // Configuracoes do sistema
        $configs = [
            ['chave' => 'empresa_nome', 'valor' => 'ERP Legado Ltda', 'tipo' => 'string', 'grupo' => 'geral'],
            ['chave' => 'empresa_cnpj', 'valor' => '00.000.000/0001-00', 'tipo' => 'string', 'grupo' => 'geral'],
            ['chave' => 'empresa_telefone', 'valor' => '(11) 3000-0000', 'tipo' => 'string', 'grupo' => 'geral'],
            ['chave' => 'empresa_email', 'valor' => 'contato@erp-legado.com.br', 'tipo' => 'string', 'grupo' => 'geral'],
            ['chave' => 'notificar_estoque_baixo', 'valor' => '1', 'tipo' => 'boolean', 'grupo' => 'estoque'],
            ['chave' => 'estoque_negativo_permitido', 'valor' => '0', 'tipo' => 'boolean', 'grupo' => 'estoque'],
            ['chave' => 'limite_credito_padrao', 'valor' => '5000', 'tipo' => 'integer', 'grupo' => 'clientes'],
            ['chave' => 'email_confirmacao_pedido', 'valor' => '1', 'tipo' => 'boolean', 'grupo' => 'email'],
            ['chave' => 'taxa_juros_mensal', 'valor' => '1.99', 'tipo' => 'string', 'grupo' => 'pagamento'],
            ['chave' => 'versao_sistema', 'valor' => '1.7.3', 'tipo' => 'string', 'grupo' => 'geral'],
        ];

        foreach ($configs as $config) {
            $config['created_at'] = now();
            $config['updated_at'] = now();
            DB::table('configuracoes')->insert($config);
        }

        // Pedidos de exemplo
        $pedidosDados = [
            [
                'cliente_id' => 1,
                'vendedor_id' => $vendedor1Id,
                'status' => 'entregue',
                'status_pagamento' => 'aprovado',
                'forma_pagamento' => 'cartao_credito',
                'parcelas' => 3,
                'data_pedido' => now()->subDays(5),
                'data_confirmacao' => now()->subDays(5),
                'data_faturamento' => now()->subDays(4),
                'data_envio' => now()->subDays(3),
                'data_entrega' => now()->subDays(1),
            ],
            [
                'cliente_id' => 2,
                'vendedor_id' => $vendedor1Id,
                'status' => 'confirmado',
                'status_pagamento' => 'pendente',
                'forma_pagamento' => 'boleto',
                'parcelas' => 1,
                'data_pedido' => now()->subDays(2),
                'data_confirmacao' => now()->subDays(2),
            ],
            [
                'cliente_id' => 3,
                'vendedor_id' => $vendedor2Id,
                'status' => 'novo',
                'status_pagamento' => 'pendente',
                'forma_pagamento' => 'pix',
                'parcelas' => 1,
                'data_pedido' => now()->subHours(3),
            ],
            [
                'cliente_id' => 5,
                'vendedor_id' => $vendedor1Id,
                'status' => 'enviado',
                'status_pagamento' => 'aprovado',
                'forma_pagamento' => 'cartao_debito',
                'parcelas' => 1,
                'data_pedido' => now()->subDays(7),
                'data_confirmacao' => now()->subDays(7),
                'data_faturamento' => now()->subDays(6),
                'data_envio' => now()->subDays(5),
                'codigo_rastreio' => 'BR123456789',
            ],
            [
                'cliente_id' => 4,
                'vendedor_id' => $vendedor2Id,
                'status' => 'cancelado',
                'status_pagamento' => 'estornado',
                'forma_pagamento' => 'dinheiro',
                'parcelas' => 1,
                'data_pedido' => now()->subDays(10),
                'data_cancelamento' => now()->subDays(9),
                'motivo_cancelamento' => 'Cliente desistiu da compra',
            ],
        ];

        foreach ($pedidosDados as $i => $pedidoData) {
            $pedidoData['created_by'] = $pedidoData['vendedor_id'];
            $pedidoData['created_at'] = $pedidoData['data_pedido'];
            $pedidoData['updated_at'] = now();
            $pedidoId = DB::table('pedidos')->insertGetId($pedidoData);

            // gera numero
            $numero = 'PED-' . $pedidoData['data_pedido']->format('Ymd') . '-' . str_pad($pedidoId, 6, '0', STR_PAD_LEFT);
            DB::table('pedidos')->where('id', $pedidoId)->update(['numero' => $numero]);

            // itens do pedido
            $itensPorPedido = [
                [1, 2], // pedido 1: notebook + monitor
                [3, 4, 6], // pedido 2: teclado + mouse + papel
                [10, 4], // pedido 3: smartphone + mouse
                [5, 6], // pedido 4: impressora + papel
                [7], // pedido 5: caneta
            ];

            $subtotal = 0;
            $itens = $itensPorPedido[$i] ?? [1];

            foreach ($itens as $itemIndex) {
                $produto = DB::table('produtos')->where('id', $itemIndex)->first();
                if (!$produto) continue;

                $quantidade = rand(1, 3);
                $precoTotal = $produto->preco_venda * $quantidade;
                $desconto = 0;

                DB::table('pedido_produtos')->insert([
                    'pedido_id' => $pedidoId,
                    'produto_id' => $produto->id,
                    'quantidade' => $quantidade,
                    'preco_unitario' => $produto->preco_venda,
                    'preco_total' => $precoTotal,
                    'desconto' => $desconto,
                    'desconto_percentual' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $subtotal += $precoTotal - $desconto;
            }

            // atualiza totals
            $frete = rand(0, 50);
            DB::table('pedidos')->where('id', $pedidoId)->update([
                'valor_subtotal' => $subtotal,
                'valor_total' => $subtotal + $frete,
                'valor_frete' => $frete,
            ]);

            // pagamentos para pedidos aprovados
            if (in_array($pedidoData['status_pagamento'], ['aprovado', 'pendente'])) {
                $pedidoTotal = DB::table('pedidos')->where('id', $pedidoId)->value('valor_total');
                DB::table('pagamentos')->insert([
                    'pedido_id' => $pedidoId,
                    'cliente_id' => $pedidoData['cliente_id'],
                    'valor' => $pedidoTotal,
                    'valor_pago' => $pedidoData['status_pagamento'] == 'aprovado' ? $pedidoTotal : 0,
                    'metodo' => $pedidoData['forma_pagamento'],
                    'parcelas' => $pedidoData['parcelas'],
                    'status' => $pedidoData['status_pagamento'],
                    'codigo_transacao' => 'TRX-' . uniqid(),
                    'gateway_pagamento' => 'gateway_proprio',
                    'created_by' => $pedidoData['vendedor_id'],
                    'data_pagamento' => $pedidoData['status_pagamento'] == 'aprovado' ? now()->subDays(3) : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
