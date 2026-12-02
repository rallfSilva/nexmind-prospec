<?php

namespace App\Pntp;

final class States
{
    /** @var array<string, string> */
    public const NAMES = [
        'AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas', 'BA' => 'Bahia',
        'CE' => 'Ceará', 'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo', 'GO' => 'Goiás',
        'MA' => 'Maranhão', 'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul', 'MG' => 'Minas Gerais',
        'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná', 'PE' => 'Pernambuco', 'PI' => 'Piauí',
        'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte', 'RS' => 'Rio Grande do Sul',
        'RO' => 'Rondônia', 'RR' => 'Roraima', 'SC' => 'Santa Catarina', 'SP' => 'São Paulo',
        'SE' => 'Sergipe', 'TO' => 'Tocantins',
    ];

    /** Aceita a sigla ("GO") ou o nome em qualquer grafia ("GOIÁS", "Goiás"). */
    public static function code(?string $value): ?string
    {
        $value = trim((string) $value);
        if (isset(self::NAMES[strtoupper($value)])) {
            return strtoupper($value);
        }
        $key = Text::key($value);
        foreach (self::NAMES as $code => $name) {
            if (Text::key($name) === $key) {
                return $code;
            }
        }

        return null;
    }
}
