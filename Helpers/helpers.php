<?php

if (!function_exists('formatar_moeda')) {
    function formatar_moeda($valor) {
        return 'R$ ' . number_format($valor, 2, ',', '.');
    }
}

if (!function_exists('formatar_data')) {
    function formatar_data($data) {
        if (!$data) return '';
        if (is_string($data)) $data = \Carbon\Carbon::parse($data);
        return $data->format('d/m/Y');
    }
}

if (!function_exists('formatar_data_hora')) {
    function formatar_data_hora($data) {
        if (!$data) return '';
        if (is_string($data)) $data = \Carbon\Carbon::parse($data);
        return $data->format('d/m/Y H:i:s');
    }
}

if (!function_exists('usuario_logado')) {
    function usuario_logado() {
        return auth()->user();
    }
}

if (!function_exists('verificar_permissao')) {
    function verificar_permissao($permissao) {
        // TODO: implementar sistema de permissoes real
        $user = auth()->user();
        if (!$user) return false;
        return $user->isAdmin() || $user->role == 'gerente';
    }
}

if (!function_exists('log_atividade')) {
    function log_atividade($acao, $modulo, $descricao = null, $entidade = null, $entidadeId = null) {
        try {
            \DB::table('logs_sistema')->insert([
                'usuario_id' => auth()->id(),
                'acao' => $acao,
                'modulo' => $modulo,
                'descricao' => $descricao,
                'entidade' => $entidade,
                'entidade_id' => $entidadeId,
                'ip' => request()->ip(),
                'nivel' => 'info',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            // silencia
        }
    }
}

if (!function_exists('limpar_cpf')) {
    function limpar_cpf($cpf) {
        return preg_replace('/[^0-9]/', '', $cpf);
    }
}

if (!function_exists('notificar')) {
    function notificar($usuarioId, $tipo, $titulo, $mensagem, $referenceId = null, $referenceType = null) {
        // funcao global pra notificacao - inconsistente com o model
        \DB::table('notificacoes')->insert([
            'usuario_id' => $usuarioId,
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensagem' => $mensagem,
            'canal' => 'sistema',
            'reference_id' => $referenceId,
            'reference_type' => $referenceType,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

if (!function_exists('config_sistema')) {
    function config_sistema($chave, $default = null) {
        return \App\Models\Configuracao::get($chave, $default);
    }
}

if (!function_exists('gerar_numero_pedido')) {
    function gerar_numero_pedido() {
        // race condition classica - se dois pedidos forem criados ao mesmo tempo
        $ultimo = \App\Models\Pedido::orderBy('id', 'desc')->first();
        $proximo = $ultimo ? $ultimo->id + 1 : 1;
        return 'PED-' . date('Ymd') . '-' . str_pad($proximo, 6, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('array_para_select')) {
    function array_para_select($collection, $valueField = 'id', $labelField = 'nome') {
        // helper pra popular selects - usado em lugares legado
        $result = [];
        foreach ($collection as $item) {
            $result[$item->$valueField] = $item->$labelField;
        }
        return $result;
    }
}
