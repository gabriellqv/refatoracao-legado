<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Categoria extends Model
{
    use SoftDeletes;

    protected $table = 'categorias';

    protected $fillable = ['nome', 'descricao', 'categoria_pai_id', 'slug', 'ativo', 'ordem'];

    public function produtos()
    {
        return $this->hasMany(Produto::class);
    }

    public function categoriaPai()
    {
        return $this->belongsTo(Categoria::class, 'categoria_pai_id');
    }

    public function subcategorias()
    {
        return $this->hasMany(Categoria::class, 'categoria_pai_id');
    }
}
