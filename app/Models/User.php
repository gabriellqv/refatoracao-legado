<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'cpf', 'telefone', 'celular',
        'endereco', 'cidade', 'estado', 'cep', 'role', 'ativo',
        'is_admin', 'permissao_id', 'avatar_url', 'observacoes',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'ultimo_login' => 'datetime',
        'ativo' => 'boolean',
        'is_admin' => 'boolean',
    ];

    // relacionamento - inconsistente, sem FK definida
    public function pedidos()
    {
        return $this->hasMany(Pedido::class, 'vendedor_id');
    }

    // gambiarra: metodo que faz query direta
    public function getPedidosCountAttribute()
    {
        // N+1 classico
        return \App\Models\Pedido::where('vendedor_id', $this->id)->count();
    }

    // metodo duplicado em varios lugares
    public function isAdmin()
    {
        return $this->is_admin || $this->role == 'admin';
    }

    // tem isAdmin() e is_admin...
    public function verificarPermissao($permissao)
    {
        // TODO: implementar sistema de permissoes
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->role == 'gerente' && in_array($permissao, ['ver_pedidos', 'criar_pedidos'])) {
            return true;
        }

        return false;
    }

    public function notificacoes()
    {
        return $this->hasMany(Notificacao::class, 'usuario_id');
    }

    public function logs()
    {
        return $this->hasMany(LogSistema::class, 'usuario_id');
    }
}
