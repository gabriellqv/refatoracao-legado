<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notificacao extends Model
{
    protected $table = 'notificacoes';

    protected $fillable = [
        'usuario_id', 'tipo', 'titulo', 'mensagem',
        'link', 'lida', 'lida_em', 'canal',
        'reference_id', 'reference_type',
    ];

    protected $casts = [
        'lida' => 'boolean',
        'lida_em' => 'datetime',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function marcarComoLida()
    {
        $this->lida = true;
        $this->lida_em = now();
        $this->save();
    }
}
