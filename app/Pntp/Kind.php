<?php

namespace App\Pntp;

/** Tipo de órgão usado nos filtros e na prospecção. */
final class Kind
{
    /** @var array<string, string> */
    public const LABELS = [
        'prefeitura' => 'Prefeitura',
        'camara' => 'Câmara Municipal',
        'consorcio' => 'Consórcio público',
        'estatal' => 'Estatal',
        'outro' => 'Outro órgão',
    ];

    public static function detect(string $power, string $sphere, string $name): string
    {
        $name = Text::key($name);
        $power = Text::key($power);
        if (str_starts_with($power, 'consorcio')) {
            return 'consorcio';
        }
        if (str_starts_with($power, 'estatais') || str_starts_with($power, 'estatal')) {
            return 'estatal';
        }
        if ($sphere === 'Municipal' && $power === 'executivo' && (str_contains($name, 'prefeitura') || str_starts_with($name, 'municipio'))) {
            return 'prefeitura';
        }
        if ($sphere === 'Municipal' && $power === 'legislativo' && str_contains($name, 'camara')) {
            return 'camara';
        }

        return 'outro';
    }

    /** "Prefeitura Municipal de São Félix do Xingu" → "São Félix do Xingu". */
    public static function municipalityFromName(string $name): ?string
    {
        if (preg_match('/^(?:prefeitura|c[âa]mara)\s+municipal\s+(?:de|do|da|dos|das)\s+(.+)$/iu', trim($name), $m)) {
            return trim($m[1]);
        }

        return null;
    }
}
