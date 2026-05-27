<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class LogService
{
    // service de log criado tardiamente
    // alguns lugares usam, outros ainda inserem direto na tabela

    public function registrar($acao, $modulo, $descricao = null, $usuarioId = null, $entidade = null, $entidadeId = null, $nivel = 'info')
    {
        DB::table('logs_sistema')->insert([
            'usuario_id' => $usuarioId,
            'acao' => $acao,
            'modulo' => $modulo,
            'descricao' => $descricao,
            'entidade' => $entidade,
            'entidade_id' => $entidadeId,
            'nivel' => $nivel,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function registrarErro($modulo, $descricao, $usuarioId = null)
    {
        $this->registrar('erro', $modulo, $descricao, $usuarioId, null, null, 'error');
    }

    /**
     * @deprecated nao usar - query pesada
     */
    public function buscarLogs($filtros = [])
    {
        $query = DB::table('logs_sistema');

        if (!empty($filtros['modulo'])) {
            $query->where('modulo', $filtros['modulo']);
        }

        if (!empty($filtros['usuario_id'])) {
            $query->where('usuario_id', $filtros['usuario_id']);
        }

        if (!empty($filtros['nivel'])) {
            $query->where('nivel', $filtros['nivel']);
        }

        if (!empty($filtros['data_inicio'])) {
            $query->where('created_at', '>=', $filtros['data_inicio']);
        }

        return $query->orderBy('created_at', 'desc')
            ->limit(500)
            ->get();
    }

    public function limparLogsAntigos($dias = 90)
    {
        // FIXME: isso deveria ser um job agendado
        $data = now()->subDays($dias);
        DB::table('logs_sistema')->where('created_at', '<', $data)->delete();
    }
}
