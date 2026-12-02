<?php

namespace App\Pntp;

/**
 * Níveis de transparência do PNTP, do mais baixo ao mais alto.
 *
 * Diamante, Ouro e Prata recebem selo. Elevado tem índice de 75% ou mais, mas
 * não cumpre todos os critérios essenciais, por isso fica sem selo. Em 2022 a
 * Atricon publicou esse mesmo caso como "Intermediário*"; aqui ele vira Elevado
 * e o rótulo original fica guardado em evaluations.level_raw.
 */
final class Level
{
    public const NOT_EVALUATED = 'Não avaliado';

    /** @var array<string, int> */
    public const ORDER = [
        'Inexistente' => 0,
        'Inicial' => 1,
        'Básico' => 2,
        'Intermediário' => 3,
        'Elevado' => 4,
        'Prata' => 5,
        'Ouro' => 6,
        'Diamante' => 7,
    ];

    public const SEALS = ['Diamante', 'Ouro', 'Prata'];

    /** Níveis que interessam à prospecção: avaliados e sem selo. */
    public const BELOW_SILVER = ['Elevado', 'Intermediário', 'Básico', 'Inicial', 'Inexistente'];

    /** Converte o rótulo publicado pela Atricon no nível padronizado. */
    public static function normalize(?string $raw): string
    {
        $label = trim((string) $raw);
        if ($label === 'Intermediário*') {
            return 'Elevado';
        }
        foreach (array_keys(self::ORDER) as $level) {
            if (mb_strtolower($label) === mb_strtolower($level)) {
                return $level;
            }
        }

        return self::NOT_EVALUATED;
    }

    public static function hasSeal(?string $level): bool
    {
        return in_array($level, self::SEALS, true);
    }

    public static function isBelowSilver(?string $level): bool
    {
        return in_array($level, self::BELOW_SILVER, true);
    }

    /** -1 caiu, 0 manteve, 1 subiu, null quando falta um dos dois. */
    public static function compare(?string $before, ?string $after): ?int
    {
        if (! isset(self::ORDER[$before ?? ''], self::ORDER[$after ?? ''])) {
            return null;
        }

        return self::ORDER[$after] <=> self::ORDER[$before];
    }
}
