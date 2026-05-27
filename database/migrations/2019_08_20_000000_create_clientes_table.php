<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 08/2019 - Criada no Laravel 5.8, antes da tabela de usuarios sequer ter terminado
// Colunas financeiras na tabela de clientes pq era "mais rapido" na epoca

class CreateClientesTable extends Migration
{
    public function up()
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('nome');
            $table->string('razao_social')->nullable();
            $table->string('tipo');

            $table->string('cpf_cnpj', 18)->nullable();
            $table->string('rg_ie', 20)->nullable();

            $table->string('email')->nullable();
            $table->string('telefone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();

            $table->text('endereco')->nullable();
            $table->string('cidade')->nullable();
            $table->string('estado', 2)->nullable();
            $table->string('cep', 9)->nullable();

            $table->decimal('limite_credito', 12, 2)->default(0);
            $table->decimal('saldo_devedor', 12, 2)->default(0);

            $table->string('status')->default('ativo');
            $table->text('observacoes')->nullable();

            $table->string('contato_nome')->nullable();
            $table->string('contato_cargo')->nullable();
            $table->date('data_ultima_compra')->nullable();
            $table->boolean('enviar_email_promocional')->default(true);
            $table->integer('categoria_cliente_id')->nullable();

            $table->unsignedBigInteger('vendedor_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('clientes');
    }
}
