<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 09/2019 - criada as pressas pq cliente comecou a cobrar modulo de pagamentos
// Tabela foi criada depois que os pedidos ja estavam rodando ha semanas

class CreatePagamentosTable extends Migration
{
    public function up()
    {
        Schema::create('pagamentos', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('pedido_id');
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->decimal('valor', 12, 2);
            $table->decimal('valor_pago', 12, 2)->default(0);
            $table->string('metodo');
            $table->integer('parcelas')->default(1);
            $table->string('status')->default('pendente');

            $table->string('codigo_transacao')->nullable();
            $table->string('bandeira_cartao')->nullable();
            $table->string('ultimos_digitos', 4)->nullable();
            $table->string('codigo_boleto')->nullable();
            $table->string('url_boleto', 500)->nullable();
            $table->dateTime('data_vencimento_boleto')->nullable();
            $table->string('chave_pix')->nullable();
            $table->string('tipo_chave_pix')->nullable();

            $table->dateTime('data_pagamento')->nullable();
            $table->dateTime('data_aprovacao')->nullable();

            $table->string('gateway_pagamento')->default('gateway_proprio');
            $table->string('gateway_id_externo')->nullable();
            $table->text('gateway_response')->nullable();

            $table->text('observacoes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('pagamentos');
    }
}
