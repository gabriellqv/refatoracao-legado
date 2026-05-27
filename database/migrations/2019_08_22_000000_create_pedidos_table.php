<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePedidosTable extends Migration
{
    public function up()
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('numero')->nullable();
            $table->unsignedBigInteger('cliente_id');
            $table->unsignedBigInteger('vendedor_id')->nullable();

            $table->decimal('valor_subtotal', 12, 2)->default(0);
            $table->decimal('valor_desconto', 12, 2)->default(0);
            $table->decimal('valor_acrescimo', 12, 2)->default(0);
            $table->decimal('valor_frete', 12, 2)->default(0);
            $table->decimal('valor_total', 12, 2)->default(0);

            $table->string('status')->default('novo');

            $table->dateTime('data_pedido')->nullable();
            $table->dateTime('data_confirmacao')->nullable();
            $table->dateTime('data_faturamento')->nullable();
            $table->dateTime('data_envio')->nullable();
            $table->dateTime('data_entrega')->nullable();
            $table->dateTime('data_cancelamento')->nullable();

            $table->string('transportadora')->nullable();
            $table->string('codigo_rastreio')->nullable();

            $table->string('forma_pagamento')->nullable();
            $table->integer('parcelas')->default(1);
            $table->string('status_pagamento')->default('pendente');

            $table->text('observacoes')->nullable();
            $table->text('observacoes_internas')->nullable();

            $table->string('origem_pedido')->default('interno');
            $table->boolean('pedido_urgente')->default(false);
            $table->string('prioridade', 20)->default('normal');
            $table->text('motivo_cancelamento')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pedido_produtos', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('pedido_id');
            $table->unsignedBigInteger('produto_id');

            $table->integer('quantidade');
            $table->decimal('preco_unitario', 10, 2);
            $table->decimal('preco_total', 10, 2);
            $table->decimal('desconto', 10, 2)->default(0);
            $table->decimal('desconto_percentual', 5, 2)->default(0);

            $table->string('lote')->nullable();
            $table->text('observacao_item')->nullable();

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('pedido_produtos');
        Schema::dropIfExists('pedidos');
    }
}
