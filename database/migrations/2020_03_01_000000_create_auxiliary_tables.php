<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_resets', function (Blueprint $table) {
            $table->string('email')->index();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        // tabela de tokens antiga - mantida por compatibilidade
        Schema::create('tokens_legado', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('usuario_id');
            $table->string('token', 64);
            $table->string('tipo')->default('api'); // api, reset, confirmacao
            $table->dateTime('expira_em')->nullable();
            $table->boolean('usado')->default(false);
            $table->timestamps();
        });

        // tabela de parametros do sistema - tudo solto
        Schema::create('configuracoes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('chave')->unique();
            $table->text('valor')->nullable();
            $table->string('tipo')->default('string'); // string, integer, boolean, json
            $table->string('grupo')->nullable(); // geral, email, pagamento, estoque
            $table->text('descricao')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracoes');
        Schema::dropIfExists('tokens_legado');
        Schema::dropIfExists('password_resets');
    }
};
