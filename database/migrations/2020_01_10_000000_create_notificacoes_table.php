<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 01/2020 - primeiro dev novo contratado (anonymous class, Laravel 7, PHP 7.4)

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificacoes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->string('tipo');
            $table->string('titulo');
            $table->text('mensagem');
            $table->string('link')->nullable();
            $table->boolean('lida')->default(false);
            $table->dateTime('lida_em')->nullable();
            $table->string('canal')->default('sistema');
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_type')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificacoes');
    }
};
