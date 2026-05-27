<?php

namespace App\Traits;

trait ApiResponse
{
    // trait com helpers de response
    // alguns controllers usam, outros fazem response manual

    protected function successResponse($data = null, $message = null, $code = 200)
    {
        $response = ['success' => true];

        if ($message) {
            $response['message'] = $message;
        }

        if ($data !== null) {
            $response['data'] = $data;
        }

        return response()->json($response, $code);
    }

    protected function errorResponse($message, $code = 400, $errors = null)
    {
        $response = [
            'success' => false,
            'error' => $message,
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    /**
     * @deprecated usar successResponse
     */
    protected function respostaSucesso($dados, $mensagem = 'Sucesso')
    {
        return response()->json([
            'status' => 'ok',
            'mensagem' => $mensagem,
            'dados' => $dados,
        ]);
    }
}
