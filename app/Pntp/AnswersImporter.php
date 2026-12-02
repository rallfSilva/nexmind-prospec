<?php

namespace App\Pntp;

use App\Models\Agency;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;
use ZipArchive;

/**
 * Importa as respostas por critério (respostas_<UF>_<ano>.xlsx) do ZIP dos dados abertos.
 *
 * Para cada órgão guarda quantos itens atendeu em cada dimensão e a lista dos
 * itens não atendidos (resposta final diferente de "sim"). Reimportar um estado
 * substitui as respostas dos órgãos daquele arquivo no ciclo.
 */
class AnswersImporter
{
    private const REQUIRED = ['ano_exercicio', 'entidade_id', 'dimensao_id', 'dimensao_texto', 'criterio_id', 'criterio_texto', 'criterio_item_id', 'item_avaliacao', 'resposta_final'];

    /** @var array<int, int> código PNTP → id do órgão */
    private array $agencies = [];

    /**
     * @param  Closure(string): void|null  $progress
     * @return array{files:int, rows:int, agencies:int, unknown:int, failed:int}
     */
    public function import(string $path, ?Closure $progress = null): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("Arquivo não encontrado: {$path}");
        }
        $this->agencies = Agency::whereNotNull('pntp_entity_id')->pluck('id', 'pntp_entity_id')->all();
        $totals = ['files' => 0, 'rows' => 0, 'agencies' => 0, 'unknown' => 0, 'failed' => 0];

        foreach ($this->sheets($path) as [$name, $sheet, $temporary]) {
            try {
                $progress && $progress($name);
                $result = $this->importSheet($sheet);
            } finally {
                if ($temporary) {
                    @unlink($sheet);
                }
            }
            $totals['files']++;
            foreach (['rows', 'agencies', 'unknown', 'failed'] as $k) {
                $totals[$k] += $result[$k];
            }
        }
        if ($totals['files'] === 0) {
            throw new RuntimeException('Nenhuma planilha respostas_<UF>_<ano>.xlsx encontrada.');
        }

        return $totals;
    }

    /** @return iterable<array{0:string, 1:string, 2:bool}> nome, caminho, se é temporário */
    private function sheets(string $path): iterable
    {
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'zip') {
            yield [basename($path), $path, false];

            return;
        }
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Não foi possível abrir o arquivo ZIP.');
        }
        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if (preg_match('#(^|/)respostas_[A-Z]{2}_\d{4}\.xlsx$#i', $entry)) {
                $entries[] = $entry;
            }
        }
        sort($entries);
        foreach ($entries as $entry) {
            $tmp = tempnam(sys_get_temp_dir(), 'resp');
            $stream = $zip->getStream($entry);
            $out = fopen($tmp, 'wb');
            stream_copy_to_stream($stream, $out);
            fclose($out);
            fclose($stream);
            yield [basename($entry), $tmp, true];
        }
        $zip->close();
    }

    /** @return array{rows:int, agencies:int, unknown:int, failed:int} */
    private function importSheet(string $path): array
    {
        $dimensions = $criteria = $items = [];
        $results = []; // agency_id => cycle => dimension_id => [ok, total]
        $failed = [];  // agency_id => cycle => [item_id => true]
        $unknown = [];
        $rows = 0;

        $reader = new Reader;
        $reader->open($path);
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $col = null;
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = $row->toArray();
                    if ($col === null) {
                        $col = array_flip(array_map(fn ($h) => trim((string) $h), $cells));
                        if ($missing = array_diff(self::REQUIRED, array_keys($col))) {
                            throw new RuntimeException('Planilha de respostas sem as colunas: '.implode(', ', $missing).'.');
                        }

                        continue;
                    }
                    $entity = (int) ($cells[$col['entidade_id']] ?? 0);
                    $itemId = (int) ($cells[$col['criterio_item_id']] ?? 0);
                    if (! $entity || ! $itemId) {
                        continue;
                    }
                    $rows++;
                    $agencyId = $this->agencies[$entity] ?? null;
                    if (! $agencyId) {
                        $unknown[$entity] = true;

                        continue;
                    }
                    $cycle = (int) $cells[$col['ano_exercicio']];
                    $dimId = (int) $cells[$col['dimensao_id']];
                    $critId = (int) $cells[$col['criterio_id']];
                    if (! isset($criteria[$critId])) {
                        $dimensions[$dimId] ??= ['id' => $dimId, 'name' => Str::limit((string) Text::clean($cells[$col['dimensao_texto']]), 120, '')];
                        $criteria[$critId] = ['id' => $critId, 'dimension_id' => $dimId] + self::splitCode((string) Text::clean($cells[$col['criterio_texto']]));
                    }
                    $items[$itemId] ??= ['id' => $itemId, 'criterion_id' => $critId, 'name' => Str::limit((string) Text::clean($cells[$col['item_avaliacao']]), 60, '')];

                    $ok = self::isYes($cells[$col['resposta_final']] ?? null);
                    $results[$agencyId][$cycle][$dimId] ??= [0, 0];
                    $results[$agencyId][$cycle][$dimId][1]++;
                    if ($ok) {
                        $results[$agencyId][$cycle][$dimId][0]++;
                    } else {
                        $failed[$agencyId][$cycle][$itemId] = true;
                    }
                }
                break;
            }
        } finally {
            $reader->close();
        }

        $failedCount = 0;
        DB::transaction(function () use ($dimensions, $criteria, $items, $results, $failed, &$failedCount) {
            foreach (array_chunk(array_values($dimensions), 500) as $chunk) {
                DB::table('pntp_dimensions')->upsert($chunk, ['id'], ['name']);
            }
            foreach (array_chunk(array_values($criteria), 500) as $chunk) {
                DB::table('pntp_criteria')->upsert($chunk, ['id'], ['dimension_id', 'code', 'text']);
            }
            foreach (array_chunk(array_values($items), 500) as $chunk) {
                DB::table('pntp_items')->upsert($chunk, ['id'], ['criterion_id', 'name']);
            }
            $resultRows = $failedRows = [];
            foreach ($results as $agencyId => $byCycle) {
                foreach ($byCycle as $cycle => $byDim) {
                    DB::table('agency_dimension_results')->where(['agency_id' => $agencyId, 'cycle' => $cycle])->delete();
                    DB::table('agency_failed_items')->where(['agency_id' => $agencyId, 'cycle' => $cycle])->delete();
                    foreach ($byDim as $dimId => [$ok, $total]) {
                        $resultRows[] = ['agency_id' => $agencyId, 'cycle' => $cycle, 'dimension_id' => $dimId, 'items_ok' => $ok, 'items_total' => $total];
                    }
                    foreach (array_keys($failed[$agencyId][$cycle] ?? []) as $itemId) {
                        $failedRows[] = ['agency_id' => $agencyId, 'cycle' => $cycle, 'item_id' => $itemId];
                    }
                }
            }
            foreach (array_chunk($resultRows, 1000) as $chunk) {
                DB::table('agency_dimension_results')->insert($chunk);
            }
            foreach (array_chunk($failedRows, 2000) as $chunk) {
                DB::table('agency_failed_items')->insertOrIgnore($chunk);
            }
            $failedCount = count($failedRows);
        });

        return ['rows' => $rows, 'agencies' => count($results), 'unknown' => count($unknown), 'failed' => $failedCount];
    }

    /** "1.1 Possui sítio oficial?" → code "1.1" e o texto. */
    public static function splitCode(string $text): array
    {
        if (preg_match('/^(\d+(?:\.\d+)*)\.?\s+(.+)$/su', $text, $m)) {
            return ['code' => $m[1], 'text' => Str::limit($m[2], 600, '')];
        }

        return ['code' => '', 'text' => Str::limit($text, 600, '')];
    }

    public static function isYes(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(mb_strtolower(trim((string) $value)), ['1', 'true', 'sim', 'verdadeiro'], true);
    }
}
