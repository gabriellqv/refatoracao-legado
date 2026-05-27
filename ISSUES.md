================================================================
ISSUES - ERP LEGADO (Simulacao Jira/GitHub Issues)
================================================================

PRIORIDADE: P0 (Critica) | P1 (Alta) | P2 (Media) | P3 (Baixa)

----------------------------------------------------------------
BUGS
----------------------------------------------------------------

[P1] #BUG-001 - Estoque negativo permitido em alguns fluxos
  Modulo: Estoque
  Descricao: Ao criar pedido, o sistema nao bloqueia estoque insuficiente
  em todos os casos. O comentario "cliente pediu urgente" permite estoque
  negativo no PedidoController::store() linha ~140.
  Impacto: Vendas com estoque inexistente, divergencia fiscal.
  Reproduzir: Criar pedido com quantidade maior que estoque disponivel.

[P1] #BUG-002 - Numero de pedido duplicado em race condition
  Modulo: Pedidos
  Descricao: Pedido::gerarNumero() usa MAX(id)+1 sem lock,
  pode gerar numeros duplicados se dois pedidos forem criados
  simultaneamente.
  Arquivo: app/Models/Pedido.php:gerarNumero()

[P2] #BUG-003 - N+1 no dashboard e listagem de pedidos
  Modulo: Dashboard / Pedidos
  Descricao: Varios endpoints fazem queries em loop.
  DashboardController, PedidoController::dashboard() e PedidoController::index()
  tem problemas de performance.
  Impacto: Dashboard lento com muitos dados.

[P2] #BUG-004 - Email enviado sincrono no controller
  Modulo: Pedidos
  Descricao: PedidoController::store() envia email diretamente com Mail::send()
  sem usar fila. Se o servidor SMTP estiver lento, a criacao do pedido
  demora 5-10 segundos.
  Arquivo: app/Http/Controllers/Api/V1/PedidoController.php:290

[P2] #BUG-005 - Calculo de margem duplicado em 3 lugares
  Modulo: Produtos
  Descricao: O calculo de margem de lucro esta duplicado no Model Produto,
  no ProdutoController::store() e no ProdutoController::update().
  Cada um calcula de forma ligeiramente diferente.
  Arquivos: app/Models/Produto.php, app/Http/Controllers/Api/V1/ProdutoController.php

[P2] #BUG-006 - Saldo devedor calculado incorretamente
  Modulo: Clientes
  Descricao: Cliente::atualizarSaldoDevedor() calcula o saldo somando
  pedidos pendentes e subtraindo pagamentos, mas nao considera pedidos
  parcialmente pagos ou estornados.
  Arquivo: app/Models/Cliente.php

[P3] #BUG-007 - Autenticacao inconsistente entre endpoints
  Modulo: Autenticacao
  Descricao: Alguns endpoints usam sanctum, outros verificam token legado,
  outros nao tem autenticacao. Login via token legado ainda funciona mas
  deveria ter sido descontinuado.
  Arquivos: app/Http/Middleware/AutenticacaoMiddleware.php, routes/api.php

[P3] #BUG-008 - Response de API inconsistente
  Modulo: Geral
  Descricao: Alguns endpoints retornam {success: true, data: ...},
  outros {status: 'success', data: ...}, outros {data: ...} direto.
  Nao ha padrao.

----------------------------------------------------------------
REFATORACOES / DEBITO TECNICO
----------------------------------------------------------------

[P1] #REF-001 - Extrair logica de negocio do PedidoController
  Modulo: Pedidos
  Descricao: PedidoController tem ~500 linhas com logica de negocio,
  validacao, envio de email, criacao de pagamento, baixa de estoque,
  calculos e logs. Precisa ser separado em Services.
  Estimativa: 8-16h
  Arquivo: app/Http/Controllers/Api/V1/PedidoController.php

[P1] #REF-002 - Unificar validacoes em FormRequests
  Modulo: Geral
  Descricao: Cada controller valida de forma diferente - uns usam
  $request->validate(), outros Validator::make(), outros validam
  manualmente com ifs. Padronizar com FormRequests.

[P1] #REF-003 - Remover queries SQL diretas, usar Eloquent
  Modulo: Geral
  Descricao: Varios lugares usam DB::select() e DB::table() em vez
  de Eloquent. Dificulta manutencao e testes.
  Exemplos: ProdutoController::buscar(), PedidoController::relatorio()

[P2] #REF-004 - Separar responsabilidades do ProdutoController
  Modulo: Produtos
  Descricao: Controller tem endpoint de relatorio, atualizacao de estoque
  e busca. Cada responsabilidade deveria estar em seu proprio controller
  ou service.

[P2] #REF-005 - Remover helpers globais, usar injecao de dependencia
  Modulo: Geral
  Descricao: app/Helpers/helpers.php define funcoes globais que acessam
  o banco diretamente. Dificulta testes unitarios.

[P2] #REF-006 - Migrar tokens legado para Sanctum
  Modulo: Autenticacao
  Descricao: Sistema ainda suporta tokens via tabela tokens_legado.
  Remover suporte e usar apenas Sanctum.

[P2] #REF-007 - Remover codigo morto e comentado
  Modulo: Geral
  Descricao: Existem metodos nao utilizados, codigo comentado,
  TODOs antigos e "gambiarras temporarias" que ficaram permanentes.
  Fazer limpeza sistematica.

[P2] #REF-008 - Implementar Repository Pattern nos modulos
  Modulo: Geral
  Descricao: Apenas ProdutoRepository foi implementado.
  Cliente, Pedido e Pagamento ainda fazem queries direto nos controllers.

[P3] #REF-009 - Padronizar respostas da API
  Modulo: Geral
  Descricao: Usar ApiResponse trait em todos os controllers.
  Definir formato padrao {success, data, message, errors}.

[P3] #REF-010 - Criar enums para substituir strings magicas
  Modulo: Geral
  Descricao: Status de pedido ("novo", "confirmado"...) e pagamento
  ("pendente", "aprovado"...) sao strings em todo lugar.
  Usar os enums StatusPedido e StatusPagamento ja criados.

[P3] #REF-011 - Remover colunas legadas do banco
  Modulo: Banco de dados
  Descricao: Tabelas tem colunas nao usadas (enviar_email_promocional,
  contato_nome, contato_cargo, slug, etc). Criar migration para remove-las.

----------------------------------------------------------------
MELHORIAS DE PERFORMANCE
----------------------------------------------------------------

[P1] #PERF-001 - Resolver N+1 queries
  Modulo: Geral
  Descricao: Diversos endpoints sofrem de N+1. Dashboard carrega
  relacionamentos ineficientemente. Usar eager loading consistente.

[P2] #PERF-002 - Implementar cache para queries frequentes
  Modulo: Dashboard
  Descricao: Dashboard faz queries pesadas a cada request.
  Cachear resultados por 5-15 minutos.

[P2] #PERF-003 - Otimizar query de relatorio de produtos
  Modulo: Produtos
  Descricao: ProdutoController::relatorio() faz loop em todos
  os produtos e busca ultima movimentacao individualmente (N+1).
  Usar subquery ou join.

[P3] #PERF-004 - Paginacao consistente em todos os endpoints
  Modulo: Geral
  Descricao: Alguns endpoints retornam todos os registros sem paginacao.
  Outros usam limites diferentes. Padronizar paginacao.

----------------------------------------------------------------
SEGURANCA
----------------------------------------------------------------

[P1] #SEC-001 - Verificar permissoes em todos os endpoints
  Modulo: Autenticacao
  Descricao: A verificacao de permissoes e inconsistente.
  Alguns endpoints verificam is_admin, outros nao verificam nada.
  Vendedor pode acessar dados de outros vendedores.

[P2] #SEC-002 - SQL Injection potencial em queries diretas
  Modulo: Geral
  Descricao: Embora use prepared statements na maioria, existem
  queries com concatenacao que devem ser revisadas.

[P3] #SEC-003 - Logs expondo dados sensiveis
  Modulo: Logs
  Descricao: LogSistema salva dados_antigos e dados_novos como JSON
  que podem conter dados sensiveis de usuarios/clientes.

----------------------------------------------------------------
FEATURES
----------------------------------------------------------------

[P2] #FEAT-001 - Implementar notificacoes push/email
  Modulo: Notificacoes
  Descricao: Sistema de notificacoes so funciona no canal "sistema".
  Implementar canais email e push notifications.

[P2] #FEAT-002 - Fila de processamento de email
  Modulo: Pedidos
  Descricao: Envio de email deve ser movido para Jobs em fila Redis/DB.

[P3] #FEAT-003 - Relatorios exportaveis (PDF/Excel)
  Modulo: Relatorios
  Descricao: Relatorios atualmente so retornam JSON. Adicionar
  exportacao em PDF e Excel.

[P3] #FEAT-004 - API V2 completa
  Modulo: API
  Descricao: API V2 foi iniciada mas so tem 2 endpoints.
  Completar migracao ou remover.

----------------------------------------------------------------
DOCUMENTACAO
----------------------------------------------------------------

[P2] #DOC-001 - Documentar endpoints da API
  Modulo: API
  Descricao: Nao existe documentacao de API. Criar usando Swagger/OpenAPI.

[P3] #DOC-002 - Documentar regras de negocio
  Modulo: Geral
  Descricao: Regras de negocio estao espalhadas no codigo.
  Documentar principais fluxos.

================================================================
TOTAL: 25 issues
  P1 (Critica/Alta): 9
  P2 (Media): 11
  P3 (Baixa): 5
================================================================
