<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogSistema extends Model
{
    protected $table = 'logs_sistema';

    protected $fillable = [
        'usuario_id', 'acao', 'modulo', 'descricao',
        'ip', 'user_agent', 'entidade', 'entidade_id',
        'dados_antigos', 'dados_novos', 'nivel', 'resolvido',
    ];

    protected $casts = [
        'dados_antigos' => 'array',
        'dados_novos' => 'array',
        'resolvido' => 'boolean',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
