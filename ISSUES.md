# ISSUES - ERP LEGADO (Simulacao Jira/GitHub Issues)

Este e o backlog do projeto de refatoracao. Cada item representa um problema real de sistemas legados. Conforme for resolvendo, marque o checkbox com um x nos colchetes.

Prioridades: [P0] Critica | [P1] Alta | [P2] Media | [P3] Baixa

## BUGS

* [ ] [P1] BUG-001: Estoque negativo permitido em alguns fluxos (Controller de Pedido permite cliente pediu urgente).
* [ ] [P1] BUG-002: Numero de pedido duplicado em race condition (Uso de MAX(id)+1 sem lock).
* [ ] [P2] BUG-003: N+1 no dashboard e listagem de pedidos (Queries em loop).
* [ ] [P2] BUG-004: Email enviado sincrono no controller (demora 5-10s na request).
* [ ] [P2] BUG-005: Calculo de margem duplicado em 3 lugares diferentes.
* [ ] [P2] BUG-006: Saldo devedor calculado incorretamente (ignora pedidos parcialmente pagos ou estornados).
* [ ] [P3] BUG-007: Autenticacao inconsistente entre endpoints (Sanctum vs token legado).
* [ ] [P3] BUG-008: Response de API sem padrao (success vs status vs data direto).

## REFATORACOES E DEBITO TECNICO

* [ ] [P0] REF-000: Faltam Testes Automatizados. O sistema nao possui testes! Criar cobertura minima com Pest ou PHPUnit para os fluxos criticos (Criacao de Pedido e Pagamento) ANTES de iniciar as demais refatoracoes.
* [ ] [P1] REF-001: Extrair logica de negocio do PedidoController (mais de 500 linhas de codigo espaguete).
* [ ] [P1] REF-002: Unificar validacoes em FormRequests (atualmente espalhadas em Controller, Validator e ifs).
* [ ] [P1] REF-003: Remover queries SQL diretas e usar Eloquent (varios DB::select soltos pelo codigo).
* [ ] [P1] REF-004: Acoplamento forte com APIs Externas. Codigo de pagamento chumbado direto no Controller. Criar PaymentGatewayInterface para Inversao de Dependencia.
* [ ] [P1] REF-005: Classe Deus (God Class). O model Pedido tem responsabilidades demais (envia email, processa pagamento, valida). Separar em Services e Actions dedicadas.
* [ ] [P2] REF-006: Separar responsabilidades do ProdutoController (Endpoint de relatorio, atualizacao de estoque e busca estao todos la).
* [ ] [P2] REF-007: Remover helpers globais que acessam o banco (usar Injecao de Dependencia).
* [ ] [P2] REF-008: Migrar autenticacao para usar apenas Sanctum (remover tabela e logica de tokens_legado).
* [ ] [P2] REF-009: Remover codigo morto, comentado e gambiarras temporarias.
* [ ] [P2] REF-010: Implementar Repository Pattern nos demais modulos (Cliente, Pedido, Pagamento).
* [ ] [P3] REF-011: Padronizar respostas da API usando o ApiResponse trait.
* [ ] [P3] REF-012: Usar Enums para status de Pedido e Pagamento (remover strings magicas repetidas).
* [ ] [P3] REF-013: Remover colunas legadas nao usadas do banco via nova migration.

## MELHORIAS DE PERFORMANCE

* [ ] [P1] PERF-001: Resolver queries N+1 no Dashboard carregando relacionamentos eficientemente.
* [ ] [P2] PERF-002: Implementar Cache para queries pesadas do Dashboard (TTL de 5-15 min).
* [ ] [P2] PERF-003: Otimizar query de relatorio de produtos (hoje faz loop para buscar a ultima movimentacao).
* [ ] [P3] PERF-004: Padronizar paginacao (alguns endpoints retornam tudo, outros limitam).

## SEGURANCA

* [ ] [P1] SEC-001: Verificar permissoes de Autorizacao em todos os endpoints (risco de vendedor acessando dados de outro).
* [ ] [P2] SEC-002: Validar SQL Injection potencial em queries diretas com concatenacao manual.
* [ ] [P3] SEC-003: Logs do sistema expondo dados sensiveis (senhas e dados JSON no LogSistema).

## FEATURES

* [ ] [P2] FEAT-001: Implementar notificacoes via Email/Push (hoje so funciona no canal sistema do DB).
* [ ] [P2] FEAT-002: Movimentar envio de email para Fila assincrona (Jobs/Redis).
* [ ] [P3] FEAT-003: Relatorios exportaveis em PDF e Excel.
* [ ] [P3] FEAT-004: Completar a API V2 ou remover de vez os endpoints orfaos.

## DOCUMENTACAO

* [ ] [P2] DOC-001: Documentar endpoints da API (Swagger/OpenAPI).
* [ ] [P3] DOC-002: Documentar principais fluxos de regras de negocio.
