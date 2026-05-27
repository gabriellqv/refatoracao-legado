# ERP Legado

Sistema de controle de estoque e vendas. Este projeto e um legado realista, criado exclusivamente para pratica de refatoracao profissional.

**ATENCAO: este codigo e propositalmente ruim.** Foi escrito com problemas de arquitetura, ma organizacao, duplicacao de logica, queries mal otimizadas e decisoes contraditorias. Ele nao serve como referencia de boas praticas. Nunca use este codigo como exemplo de como se deve programar. Ele existe para voce aprender a ler codigo ruim, debugar, refatorar e melhorar um sistema legado real sem quebrar o que ja funciona.

O projeto simula um ERP de empresa de medio porte, desenvolvido durante anos por varios programadores com niveis diferentes de experiencia, sob pressao por entrega e com mudancas constantes de escopo. Tudo aqui e funcional, mas dificil de manter de proposito.

## Stack

Laravel 9 (atual), MySQL 5.7, Redis (configuracao parcial, nunca terminada) e APIs REST.

## Historico de evolucao

| Periodo | Laravel | PHP | Evento |
| --- | --- | --- | --- |
| 08/2018 | 5.6 | 7.1 | Inicio do sistema. Tabelas principais criadas (users, clientes, produtos, pedidos) |
| 05/2019 | 5.8 | 7.2 | Modulo de pagamentos e categorias adicionados. Nomes inconsistentes por pressa |
| 11/2019 | 6.0 | 7.3 | Movimentacao de estoque implementada. Nome da tabela fugiu do padrao |
| 01/2020 | 7.0 | 7.4 | Primeiro dev novo contratado. Notificacoes e logs criados |
| 03/2020 | 7.x | 7.4 | Tabelas auxiliares, tokens legados e configuracoes adicionados |
| 05/2022 | 9.0 | 8.1 | Upgrade grande. Sanctum adicionado mas tokens legados mantidos |
| 09/2022 | 9.x | 8.1 | Enums do PHP 8.1 criados, mas ninguem parou pra migrar strings magicas |
| 2023 | 9.x | 8.1 | Estado atual. v1.7.3. API V2 iniciada e abandonada

## Modulos

| Modulo | Status | Observacoes |
| --- | --- | --- |
| Autenticacao | Funcional | Sanctum misturado com tokens legados de um sistema antigo |
| Usuarios | Funcional | CRUD basico, permissoes inconsistentes |
| Produtos | Funcional | CRUD, controle de estoque, relatorio embutido no controller |
| Estoque | Funcional | Movimentacao manual, estoque negativo permitido em alguns fluxos |
| Pedidos | Funcional | Fluxo completo com calculos duplicados e regras espalhadas |
| Clientes | Funcional | CRUD basico, saldo devedor calculado incorretamente |
| Pagamentos | Funcional | Gateway proprio mockado, processamento sincrono |
| Relatorios | Parcial | Logica de relatorio esta dentro dos controllers |
| Notificacoes | Parcial | Apenas o canal "sistema" funciona, email e push nunca foram implementados |
| Logs | Funcional | Tabela `logs_sistema`, insercoes diretas em varios lugares |
| Dashboard | Funcional | Queries sem cache, N+1, lentidao com volume alto de dados |

## Instalacao

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed
```

### Dados de acesso (gerados pelo Seeder)

| Usuario | Email | Senha | Role |
| --- | --- | --- | --- |
| Admin Sistema | admin@empresa.com.br | 12345678 | admin |
| Carlos Silva | carlos@empresa.com.br | 12345678 | vendedor |
| Ana Oliveira | ana@empresa.com.br | 12345678 | vendedor |
| Pedro Santos | pedro@empresa.com.br | 12345678 | gerente |
| Marina Costa | marina@empresa.com.br | 12345678 | operador |

## Estrutura de diretorios

```
app/
  Controllers/
    Api/V1/          Controllers com 300 a 500 linhas, tudo misturado
    Api/V2/          Versao 2 da API iniciada e abandonada
    Web/             Controller web do dashboard
  Models/            Models Eloquent com relacionamentos inconsistentes
    Legacy/          Diretorio vazio, legado de uma tentativa de reorganizacao
  Services/          Services criados depois, usados apenas em alguns lugares
  Repositories/      Apenas ProdutoRepository implementado, o resto ficou pra depois
  Helpers/           Funcoes globais e classe Utils generica com metodos acumulados
  Traits/            ApiResponse e TemLogs, usados de forma inconsistente
  Jobs/              Jobs parcialmente implementados, email ainda e enviado no controller
  Events/            Eventos criados mas raramente disparados
  Listeners/         Um listener registrado que as vezes nao executa
  Mail/              Mailables criados, porem o envio e direto e sincrono
  Exceptions/        Excecoes customizadas que quase ninguem lanca
  Enums/             Enums do PHP 8.1 criados tardiamente, strings magicas ainda dominam
  Providers/         Providers com bindings quebrados e codigo comentado
database/
  migrations/        Tabelas com colunas legadas, nomes inconsistentes, FKs ausentes
  seeders/           Dados de teste com usuarios, produtos, clientes e pedidos
routes/
  api.php            Rotas desorganizadas, algumas duplicadas, middlewares inconsistentes
  web.php            Rota para o dashboard web
resources/
  views/
    dashboard/       Dashboard basico com Bootstrap
    emails/          Template de email de confirmacao de pedido
```

## Problemas reais que voce vai encontrar

Controle de estoque permitindo valores negativos em certos fluxos (comentario no codigo: "cliente pediu urgente, depois a gente ve").

Geracao de numero de pedido suscetivel a race condition. Se dois pedidos entrarem ao mesmo tempo, podem receber o mesmo numero.

Email de confirmacao enviado direto no controller, sem fila. Se o servidor SMTP estiver lento, a resposta da API demora varios segundos.

Calculo de margem de lucro duplicado em tres lugares diferentes (Model Produto, ProdutoController::store e ProdutoController::update), cada um com uma implementacao ligeiramente diferente.

Dashboard com N+1 queries. A listagem de pedidos conta itens de cada pedido individualmente dentro de um loop.

Saldo devedor do cliente calculado sem considerar pagamentos parciais ou estornados.

Autenticacao com dois sistemas rodando em paralelo: Sanctum (implementado pela metade) e tokens legados (de um sistema anterior que ninguem removeu).

Respostas da API sem padrao definido. Tres formatos diferentes convivem no mesmo sistema: `{success, data}`, `{status, data}` e `{data}` direto.

Validacoes em tres estilos diferentes: FormRequest (apenas PedidoRequest), `Validator::make()` manual e validacao com `if` inline.

Queries SQL cruas (`DB::select`, `DB::table`) misturadas com Eloquent no mesmo arquivo, no mesmo metodo, sem criterio.

Migracoes com colunas que ninguem usa (`categoria_cliente_id`, `enviar_email_promocional`, `slug`, `contato_nome`), campos redundantes (`telefone` e `celular` na mesma tabela) e foreign keys ausentes.

Tentativas de melhoria abandonadas no meio: Repository so para Produto, Services que metade do sistema ignora, API V2 com dois endpoints, Enums que quase ninguem referencia.

Codigo comentado, TODOs de anos atras, "gambiarras temporarias" que se tornaram permanentes e comentarios como "nao remover isso" sem explicacao do motivo.

## Issues

O arquivo `ISSUES.md` contem 25 tickets simulando um board real (Jira, GitHub Issues), misturando bugs, refatoracoes, melhorias de performance, correcoes de seguranca e dividas tecnicas. Cada ticket tem prioridade, modulo afetado, descricao do problema e indicacao do arquivo onde o codigo problematico esta.

## Para que serve este projeto

Este codigo existe para voce treinar exatamente o que encontrara em empresas com sistemas legados reais:

Ler codigo que outra pessoa escreveu sem conhecer o contexto completo.

Debugar problemas que so aparecem em condicoes especificas (race condition, edge cases de validacao, calculos errados em cenarios especificos).

Refatorar com seguranca, aplicando SOLID, separando responsabilidades e extraindo Services sem quebrar as funcionalidades que ja funcionam.

Modularizar um monolito, movendo regras de negocio dos controllers para camadas adequadas.

Melhorar performance identificando N+1, adicionando cache e otimizando queries sem alterar o comportamento do sistema.

Padronizar codigo inconsistente (respostas da API, validacoes, nomenclatura) enquanto o sistema continua em producao.

Trabalhar com divida tecnica real, decidindo o que priorizar, o que refatorar primeiro e o que pode esperar.

## O Plano de Refatoracao (Roadmap)

A ideia nao e apagar tudo e fazer de novo. A abordagem sera profissional e progressiva:

1. **Blindagem com Testes:** Criar testes de regressao (Feature Tests) para os fluxos criticos (como a criacao de pedidos no `PedidoController`), garantindo que o comportamento atual seja mantido intacto.
2. **Separacao de Responsabilidades:** Extrair validacoes inline dos controllers para classes `FormRequest`.
3. **Camada de Servico:** Remover a logica pesada de negocios dos controllers e encapsular em `Services` (ex: `CheckoutService`).
4. **Desacoplamento e Assincronismo:** Tirar os disparos de e-mail e notificacoes das rotas sincronas e jogar para Filas (`Jobs`).
5. **Otimizacao de Performance:** Auditar os N+1 queries usando o Laravel Telescope e implementar Eager Loading e Cache no Dashboard.
