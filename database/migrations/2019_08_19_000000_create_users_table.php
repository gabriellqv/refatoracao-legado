<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Migration original de 2019 - criada no Laravel 5.8
// Atualizada parcialmente no upgrade pro Laravel 7 em 05/2020
// Sintaxe classica mantida por compatibilidade (PHP 7.2 na epoca)

class CreateUsersTable extends Migration
{
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();

            $table->string('cpf', 14)->nullable();
            $table->string('telefone', 20)->nullable();
            $table->string('celular', 20)->nullable();
            $table->string('endereco')->nullable();
            $table->string('cidade')->nullable();
            $table->string('estado', 2)->nullable();
            $table->string('cep', 9)->nullable();
            $table->string('role')->default('operador');
            $table->boolean('ativo')->default(true);
            $table->boolean('is_admin')->default(false);
            $table->integer('permissao_id')->nullable();
            $table->dateTime('ultimo_login')->nullable();
            $table->string('avatar_url', 500)->nullable();
            $table->text('observacoes')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('users');
    }
}
