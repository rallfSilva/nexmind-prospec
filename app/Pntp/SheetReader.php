<?php

namespace App\Pntp;

use Generator;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;

/**
 * Lê a planilha avaliacoes_pntp_<ano>.xlsx linha a linha, sem carregar o
 * arquivo inteiro na memória, e entrega cada órgão como um Record.
 *
 * A Atricon muda o formato de um ciclo para outro. Hoje há três:
 *  - 2022: 15 colunas, sem código da entidade, estado e município em maiúsculas,
 *    índice de 0 a 1 e "Intermediário*" para quem hoje seria Elevado.
 *  - 2023 a 2025: 21 colunas, com "Código Entidade" e código IBGE, índice de 0 a 1
 *    e linhas "Não Avaliado" para quem não enviou avaliação.
 *  - 2026: 28 colunas em minúsculas, nota de 0 a 100 em cada etapa
 *    (autoavaliação, validação, revisão e final), sem município e com os acentos
 *    corrompidos.
 */
final class SheetReader
{
    public const FORMAT_2022 = '2022';

    public const FORMAT_2023 = '2023-2025';

    public const FORMAT_2026 = '2026';

    public ?string $format = null;

    /** @return Generator<int, Record> */
    public function read(string $path): Generator
    {
        $reader = new Reader;
        $reader->open($path);
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $header = null;
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = $row->toArray();
                    if ($header === null) {
                        $header = array_map(fn ($h) => Text::fixEncoding(trim((string) $h)), $cells);
                        $this->format = self::detect($header);

                        continue;
                    }
                    if (count(array_filter($cells, fn ($c) => $c !== null && $c !== '')) === 0) {
                        continue;
                    }
                    $data = [];
                    foreach ($header as $i => $name) {
                        $data[$name] = $cells[$i] ?? null;
                    }
                    $record = match ($this->format) {
                        self::FORMAT_2022 => $this->from2022($data),
                        self::FORMAT_2023 => $this->from2023($data),
                        self::FORMAT_2026 => $this->from2026($data),
                    };
                    if ($record) {
                        yield $record;
                    }
                }
                break; // só a primeira aba
            }
        } finally {
            $reader->close();
        }
    }

    /** @param list<string> $header */
    public static function detect(array $header): string
    {
        return match (true) {
            in_array('nivel_final', $header, true) => self::FORMAT_2026,
            in_array('Código Entidade', $header, true) => self::FORMAT_2023,
            in_array('Poder do Ente Público', $header, true) => self::FORMAT_2022,
            default => throw new RuntimeException('Formato de planilha não reconhecido. Use o arquivo avaliacoes_pntp_<ano>.xlsx dos dados abertos do PNTP.'),
        };
    }

    /** @param array<string, mixed> $d */
    private function from2022(array $d): ?Record
    {
        $uf = States::code((string) $d['Estado']);
        if (! $uf) {
            return null;
        }
        $organ = Text::clean($d['Órgão']) ?? '';
        $power = Text::clean($d['Poder do Ente Público']) ?? '';
        $power = $power === 'Senado' ? 'Legislativo' : $power;
        $sphere = Text::clean($d['Esfera']) ?? '';
        $municipality = self::titleCase(Text::clean($d['Município']));
        $kind = match ($organ) {
            'Prefeitura' => 'prefeitura',
            'Câmara dos Vereadores' => 'camara',
            default => Kind::detect($power, $sphere, $organ),
        };
        $name = match ($kind) {
            'prefeitura' => 'Prefeitura Municipal de '.$municipality,
            'camara' => 'Câmara Municipal de '.$municipality,
            default => $organ.($sphere === 'Estadual' ? ' - '.States::NAMES[$uf] : ''),
        };
        $raw = Text::clean($d['Nível de Transparência']) ?? '';
        $level = Level::normalize($raw);

        return new Record(
            entityId: null,
            name: $name,
            uf: $uf,
            power: $power,
            sphere: $sphere,
            kind: $kind,
            municipality: $municipality,
            ibge: null,
            level: $level,
            levelRaw: $raw,
            index: self::fraction($d['Índice de Transparência']),
            essentials: self::fraction($d['% das Essenciais']),
            evaluated: $level !== Level::NOT_EVALUATED,
            validated: self::yesNo($d['Avaliação Validada?']),
            reviewed: null,
            site: null,
            sourceRef: Text::clean($d['Código Formulário']),
        );
    }

    /** @param array<string, mixed> $d */
    private function from2023(array $d): ?Record
    {
        $uf = States::code((string) $d['UF']);
        $entity = (int) $d['Código Entidade'];
        if (! $uf || $entity <= 0) {
            return null;
        }
        $name = Text::clean($d['Unidade Gestora']) ?? '';
        $power = self::power(Text::clean($d['Poder']) ?? '');
        $sphere = Text::clean($d['Esfera']) ?? '';
        $raw = Text::clean($d['Nível de Transparência']) ?? 'Não Avaliado';
        $level = Level::normalize($raw);
        $evaluated = $level !== Level::NOT_EVALUATED;
        $ibge = (int) $d['ibge'];

        return new Record(
            entityId: $entity,
            name: $name,
            uf: $uf,
            power: $power,
            sphere: $sphere,
            kind: Kind::detect($power, $sphere, $name),
            municipality: Text::clean($d['Município']),
            ibge: $ibge > 1000000 ? $ibge : null,
            level: $level,
            levelRaw: $raw,
            index: $evaluated ? self::fraction($d['Índice de Transparência']) : null,
            essentials: $evaluated ? self::fraction($d['% das Essenciais']) : null,
            evaluated: $evaluated,
            validated: $evaluated ? self::yesNo($d['Avaliação Validada?']) : null,
            reviewed: $evaluated ? self::yesNo($d['Avaliação Revisada?']) : null,
            site: self::site($d['Link Site Principal'] ?? null),
            sourceRef: Text::clean($d['id_avaliacao']),
        );
    }

    /** @param array<string, mixed> $d */
    private function from2026(array $d): ?Record
    {
        $uf = States::code((string) $d['uf']);
        $entity = (int) $d['entidade_id'];
        if (! $uf || $entity <= 0) {
            return null;
        }
        $name = Text::clean($d['nome']) ?? '';
        $power = self::power(Text::clean($d['poder']) ?? '');
        $sphere = Text::clean($d['esfera']) ?? '';
        $raw = Text::clean($d['nivel_final']) ?? '';
        $level = Level::normalize($raw);
        $stage = self::bool($d['revisao']) ? 'revisao' : (self::bool($d['validacao']) ? 'validacao' : 'avaliacao');
        $essentials = $d['essenciais_'.$stage] ?? null;

        return new Record(
            entityId: $entity,
            name: $name,
            uf: $uf,
            power: $power,
            sphere: $sphere,
            kind: Kind::detect($power, $sphere, $name),
            municipality: null,
            ibge: null,
            level: $level,
            levelRaw: $raw,
            index: self::percent($d['indice_final']),
            essentials: self::percent($essentials),
            evaluated: $level !== Level::NOT_EVALUATED,
            validated: self::bool($d['validacao']),
            reviewed: self::bool($d['revisao']),
            site: self::site($d['site'] ?? null),
            sourceRef: Text::clean($d['questionario_id']),
        );
    }

    private static function power(string $power): string
    {
        return $power === 'Consórcio' ? 'Consórcios' : $power;
    }

    /** Valor de 0 a 1 vira percentual; acima de 1 é erro do arquivo e fica vazio. */
    private static function fraction(mixed $value): ?float
    {
        if (! is_numeric($value) || $value < 0 || $value > 1.00001) {
            return null;
        }

        return round(min(1, (float) $value) * 100, 2);
    }

    private static function percent(mixed $value): ?float
    {
        if (! is_numeric($value) || $value < 0 || $value > 100.001) {
            return null;
        }

        return round(min(100, (float) $value), 2);
    }

    private static function yesNo(mixed $value): ?bool
    {
        $v = Text::key(is_scalar($value) ? (string) $value : '');

        return match (true) {
            $v === 'sim' || $value === '✔️' || $value === '✔' => true,
            $v === 'nao' || $value === '❌' => false,
            default => null,
        };
    }

    private static function bool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }
        $v = Text::key(is_scalar($value) ? (string) $value : '');

        return match ($v) {
            'true', '1', 'sim', 'verdadeiro' => true,
            'false', '0', 'nao', 'falso' => false,
            default => null,
        };
    }

    private static function site(mixed $value): ?string
    {
        $site = Text::clean(is_scalar($value) ? (string) $value : null);
        if (! $site || ! preg_match('#^https?://#i', $site)) {
            return null;
        }

        return mb_substr($site, 0, 500);
    }

    /** "SÃO JOSÉ DO RIO PRETO" → "São José do Rio Preto". */
    private static function titleCase(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $words = explode(' ', mb_convert_case(mb_strtolower($value), MB_CASE_TITLE));
        foreach ($words as $i => $w) {
            if ($i > 0 && in_array(mb_strtolower($w), ['de', 'da', 'do', 'das', 'dos', 'e', "d'"], true)) {
                $words[$i] = mb_strtolower($w);
            }
        }

        return implode(' ', $words);
    }
}
