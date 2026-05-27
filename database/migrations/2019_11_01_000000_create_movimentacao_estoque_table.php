<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 11/2019 - dev antigo (class-based)
// Nome da tabela sem padrao Laravel pq veio do sistema antigo

class CreateMovimentacaoEstoqueTable extends Migration
{
    public function up()
    {
        Schema::create('movimentacao_estoque', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('produto_id');
            $table->string('tipo');
            $table->integer('quantidade');
            $table->integer('quantidade_anterior');
            $table->integer('quantidade_posterior');

            $table->unsignedBigInteger('pedido_id')->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->text('motivo')->nullable();

            $table->string('codigo_documento', 50)->nullable();
            $table->string('numero_nota_fiscal', 50)->nullable();
            $table->decimal('valor_unitario', 10, 2)->nullable();
            $table->decimal('valor_total', 10, 2)->nullable();
            $table->string('lote', 50)->nullable();
            $table->date('data_validade')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('movimentacao_estoque');
    }
}
