<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracao extends Model
{
    protected $table = 'configuracoes';

    protected $fillable = ['chave', 'valor', 'tipo', 'grupo', 'descricao'];

    public static function get($chave, $default = null)
    {
        $config = self::where('chave', $chave)->first();
        if (!$config) {
            return $default;
        }

        return match ($config->tipo) {
            'integer' => (int) $config->valor,
            'boolean' => filter_var($config->valor, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($config->valor, true),
            default => $config->valor,
        };
    }

    public static function set($chave, $valor, $tipo = 'string')
    {
        $config = self::where('chave', $chave)->first();
        if ($config) {
            $config->valor = $valor;
            $config->save();
        } else {
            self::create(['chave' => $chave, 'valor' => $valor, 'tipo' => $tipo]);
        }
    }
}
