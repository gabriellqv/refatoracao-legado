<?php

namespace App\Exceptions;

use Exception;

class EstoqueInsuficienteException extends Exception
{
    // excecao personalizada - quase nunca lancada
    // a maioria dos lugares so retorna erro 400

    protected $produto;
    protected $estoqueAtual;
    protected $quantidadeSolicitada;

    public function __construct($produto, $estoqueAtual, $quantidadeSolicitada)
    {
        $this->produto = $produto;
        $this->estoqueAtual = $estoqueAtual;
        $this->quantidadeSolicitada = $quantidadeSolicitada;

        parent::__construct("Estoque insuficiente para {$produto->nome}. Disponivel: {$estoqueAtual}, Solicitado: {$quantidadeSolicitada}");
    }
}
