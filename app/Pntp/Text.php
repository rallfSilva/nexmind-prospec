<?php

namespace App\Pntp;

use Illuminate\Support\Str;

/** Limpeza dos textos que vêm nas planilhas da Atricon. */
final class Text
{
    /**
     * O arquivo de 2026 traz os acentos corrompidos: o UTF-8 foi lido como
     * Mac Roman ("Goi√°s" em vez de "Goiás"). Desfaz isso quando o texto tem
     * as marcas dessa troca e o resultado volta a ser UTF-8 válido.
     */
    public static function fixEncoding(?string $value): ?string
    {
        if ($value === null || ! preg_match('/[√Ã¬]/u', $value)) {
            return $value;
        }
        $bytes = @iconv('UTF-8', 'MACINTOSH//IGNORE', $value);
        if ($bytes !== false && $bytes !== '' && mb_check_encoding($bytes, 'UTF-8')) {
            return $bytes;
        }

        return $value;
    }

    /** Chave para comparar nomes: sem acento, minúscula, só letras e números. */
    public static function key(?string $value): string
    {
        $ascii = Str::ascii(mb_strtolower(trim((string) $value)));

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $ascii));
    }

    public static function clean(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $text = trim(self::fixEncoding((string) $value));

        return in_array($text, ['', '-'], true) ? null : $text;
    }
}
