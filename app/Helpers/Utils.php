<?php

namespace App\Helpers;

class Utils
{
    // classe utilitaria generica - acumulo de metodos ao longo dos anos
    // ninguem sabe o que cada coisa faz exatamente

    /**
     * Remove mascara de documento (CPF/CNPJ)
     */
    public static function limparDocumento($documento)
    {
        return preg_replace('/[^0-9]/', '', $documento);
    }

    /**
     * Formatar CPF ou CNPJ
     */
    public static function formatarDocumento($documento)
    {
        $documento = self::limparDocumento($documento);

        if (strlen($documento) == 11) {
            // CPF
            return substr($documento, 0, 3) . '.' .
                   substr($documento, 3, 3) . '.' .
                   substr($documento, 6, 3) . '-' .
                   substr($documento, 9, 2);
        } elseif (strlen($documento) == 14) {
            // CNPJ
            return substr($documento, 0, 2) . '.' .
                   substr($documento, 2, 3) . '.' .
                   substr($documento, 5, 3) . '/' .
                   substr($documento, 8, 4) . '-' .
                   substr($documento, 12, 2);
        }

        return $documento;
    }

    /**
     * Formatar telefone
     */
    public static function formatarTelefone($numero)
    {
        $numero = preg_replace('/[^0-9]/', '', $numero);

        if (strlen($numero) == 11) {
            return '(' . substr($numero, 0, 2) . ') ' .
                   substr($numero, 2, 5) . '-' .
                   substr($numero, 7, 4);
        } elseif (strlen($numero) == 10) {
            return '(' . substr($numero, 0, 2) . ') ' .
                   substr($numero, 2, 4) . '-' .
                   substr($numero, 6, 4);
        }

        return $numero;
    }

    /**
     * Gerar string aleatoria
     */
    public static function gerarToken($tamanho = 32)
    {
        return bin2hex(random_bytes($tamanho / 2));
    }

    /**
     * Formatar valor monetario
     */
    public static function formatarMoeda($valor)
    {
        return 'R$ ' . number_format($valor, 2, ',', '.');
    }

    /**
     * Calcular porcentagem
     */
    public static function calcularPorcentagem($valor, $porcentagem)
    {
        return ($valor * $porcentagem) / 100;
    }

    /**
     * Converter data para formato brasileiro
     */
    public static function dataBr($data)
    {
        if (!$data) return '';
        if (is_string($data)) $data = \Carbon\Carbon::parse($data);
        return $data->format('d/m/Y');
    }

    /**
     * Converter data/hora para formato brasileiro
     */
    public static function dataHoraBr($data)
    {
        if (!$data) return '';
        if (is_string($data)) $data = \Carbon\Carbon::parse($data);
        return $data->format('d/m/Y H:i');
    }

    /**
     * Verificar se e CPF valido
     */
    public static function validarCpf($cpf)
    {
        $cpf = preg_replace('/[^0-9]/', '', $cpf);

        if (strlen($cpf) != 11) return false;

        if (preg_match('/(\d)\1{10}/', $cpf)) return false;

        for ($t = 9; $t < 11; $t++) {
            for ($d = 0, $c = 0; $c < $t; $c++) {
                $d += $cpf[$c] * (($t + 1) - $c);
            }
            $d = ((10 * $d) % 11) % 10;
            if ($cpf[$c] != $d) return false;
        }

        return true;
    }

    /**
     * Slug - gerar de string
     */
    public static function slug($string)
    {
        $string = preg_replace('/[áàãâä]/ui', 'a', $string);
        $string = preg_replace('/[éèêë]/ui', 'e', $string);
        $string = preg_replace('/[íìîï]/ui', 'i', $string);
        $string = preg_replace('/[óòõôö]/ui', 'o', $string);
        $string = preg_replace('/[úùûü]/ui', 'u', $string);
        $string = preg_replace('/[ç]/ui', 'c', $string);
        $string = preg_replace('/[^a-z0-9]/i', '-', $string);
        $string = preg_replace('/-+/', '-', $string);
        return strtolower(trim($string, '-'));
    }

    /**
     * Calcular distancia entre duas datas em dias
     * 
     * @deprecated usar Carbon::diffInDays()
     */
    public static function diasEntre($dataInicio, $dataFim)
    {
        $inicio = strtotime($dataInicio);
        $fim = strtotime($dataFim);
        $diferenca = $fim - $inicio;
        return floor($diferenca / (60 * 60 * 24));
    }

    /**
     * Mascarar email para exibicao
     */
    public static function mascararEmail($email)
    {
        $parts = explode('@', $email);
        if (count($parts) != 2) return $email;

        $name = $parts[0];
        $domain = $parts[1];

        if (strlen($name) <= 2) {
            $masked = $name[0] . '***';
        } else {
            $masked = $name[0] . str_repeat('*', strlen($name) - 2) . substr($name, -1);
        }

        return $masked . '@' . $domain;
    }

    /**
     * Array to CSV string
     */
    public static function arrayToCsv($array, $delimitador = ',')
    {
        $output = fopen('php://temp', 'r+');
        foreach ($array as $linha) {
            fputcsv($output, (array) $linha, $delimitador);
        }
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        return $csv;
    }
}
