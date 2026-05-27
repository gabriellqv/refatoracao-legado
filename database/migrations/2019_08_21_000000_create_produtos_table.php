<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProdutosTable extends Migration
{
    public function up()
    {
        Schema::create('produtos', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('nome');
            $table->text('descricao')->nullable();
            $table->string('sku', 50)->nullable();

            $table->decimal('preco_custo', 10, 2)->default(0);
            $table->decimal('preco_venda', 10, 2)->default(0);
            $table->decimal('preco_atacado', 10, 2)->nullable();
            $table->decimal('preco_promocional', 10, 2)->nullable();
            $table->decimal('margem_lucro', 5, 2)->default(0);

            $table->integer('estoque')->default(0);
            $table->integer('estoque_minimo')->default(0);
            $table->integer('estoque_maximo')->nullable();
            $table->string('unidade', 10)->default('UN');
            $table->integer('quantidade_caixa')->nullable();

            $table->unsignedBigInteger('categoria_id')->nullable();
            $table->unsignedBigInteger('marca_id')->nullable();

            $table->string('imagem_principal', 500)->nullable();
            $table->text('imagens_adicionais')->nullable();

            $table->string('status')->default('ativo');

            $table->string('codigo_barras', 100)->nullable();
            $table->string('ncm', 10)->nullable();
            $table->decimal('peso_bruto', 8, 3)->nullable();
            $table->decimal('peso_liquido', 8, 3)->nullable();
            $table->text('tags')->nullable();

            $table->unsignedBigInteger('fornecedor_padrao_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('produtos');
    }
}
