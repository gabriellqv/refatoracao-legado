<?php

namespace App\Traits;

trait TemLogs
{
    /**
     * Trait usada em alguns models, mas nao em todos.
     * inconsistente.
     */
    public function logs()
    {
        return $this->morphMany(\App\Models\LogSistema::class, 'entidade', 'entidade', 'entidade_id');
        // morphMany nao funciona direito porque entidade nao e polimorfico
        // FIXME: corrigir
    }

    public function registrarLog($acao, $descricao = null, $usuarioId = null)
    {
        \DB::table('logs_sistema')->insert([
            'usuario_id' => $usuarioId,
            'acao' => $acao,
            'modulo' => class_basename($this),
            'descricao' => $descricao,
            'entidade' => $this->getTable(),
            'entidade_id' => $this->id,
            'nivel' => 'info',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
