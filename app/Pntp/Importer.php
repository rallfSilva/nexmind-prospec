<?php

namespace App\Pntp;

use App\Models\Agency;
use App\Models\Evaluation;
use App\Models\ImportRun;
use App\Models\Municipality;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use ZipArchive;

/**
 * Importa um ciclo do PNTP a partir dos dados abertos da Atricon.
 *
 * Reimportar o mesmo ciclo substitui as notas daquele ciclo, sem duplicar
 * órgãos. O órgão é reconhecido pelo código da entidade no PNTP; em 2022, que
 * não tem esse código, prefeituras e câmaras são ligadas pelo estado e pelo
 * nome do município. Os outros órgãos de 2022 ficam como registros próprios.
 */
class Importer
{
    /** @var array<int, int> código da entidade → id do órgão */
    private array $byEntity = [];

    /** @var array<string, list<array{id:int, entity:?int}>> uf|município|tipo → órgãos */
    private array $byPlace = [];

    /** @var array<string, int> uf|município → código IBGE */
    private array $municipalities = [];

    /** @var array<int, true> */
    private array $knownIbge = [];

    public function import(string $path, ?int $cycle = null, ?int $userId = null, ?string $fileName = null): ImportRun
    {
        $fileName ??= basename($path);
        [$sheet, $cleanup] = $this->resolveSheet($path);
        try {
            $cycle ??= self::cycleFromName($fileName) ?? self::cycleFromName($sheet);
            if (! $cycle || $cycle < 2022 || $cycle > 2100) {
                throw new RuntimeException('Não foi possível descobrir o ciclo pelo nome do arquivo. Informe o ano do ciclo.');
            }

            return DB::transaction(fn () => $this->run($sheet, $cycle, $userId, $fileName));
        } finally {
            if ($cleanup) {
                @unlink($sheet);
            }
        }
    }

    private function run(string $sheet, int $cycle, ?int $userId, string $fileName): ImportRun
    {
        $this->loadMaps();
        Evaluation::where('cycle', $cycle)->delete();

        $reader = new SheetReader;
        $counts = [];
        $read = $saved = $created = 0;
        $seen = [];
        $batch = [];
        $now = now();

        foreach ($reader->read($sheet) as $record) {
            $read++;
            $municipalityIbge = $this->municipality($record);
            [$agencyId, $isNew] = $this->agency($record, $municipalityIbge);
            $created += $isNew ? 1 : 0;
            if (isset($seen[$agencyId])) {
                continue; // a mesma entidade duas vezes no arquivo: vale a primeira linha
            }
            $seen[$agencyId] = true;
            $batch[] = [
                'agency_id' => $agencyId,
                'cycle' => $cycle,
                'level' => $record->level,
                'level_raw' => mb_substr($record->levelRaw ?: $record->level, 0, 30),
                'transparency_index' => $record->index,
                'essentials' => $record->essentials,
                'evaluated' => $record->evaluated,
                'validated' => $record->validated,
                'reviewed' => $record->reviewed,
                'site' => $record->site,
                'source_ref' => $record->sourceRef ? mb_substr($record->sourceRef, 0, 40) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $counts[$record->level] = ($counts[$record->level] ?? 0) + 1;
            if (count($batch) >= 500) {
                Evaluation::insert($batch);
                $saved += count($batch);
                $batch = [];
            }
        }
        if ($batch) {
            Evaluation::insert($batch);
            $saved += count($batch);
        }
        if ($read === 0) {
            throw new RuntimeException('A planilha não tem nenhuma linha de órgão.');
        }

        $this->refreshLatest();
        app(LeadScorer::class)->scoreAll();
        arsort($counts);

        return ImportRun::create([
            'cycle' => $cycle,
            'file_name' => mb_substr($fileName, 0, 255),
            'status' => 'concluida',
            'rows_read' => $read,
            'evaluations_saved' => $saved,
            'agencies_created' => $created,
            'rows_skipped' => $read - $saved,
            'level_counts' => $counts,
            'message' => 'Formato '.$reader->format,
            'user_id' => $userId,
        ]);
    }

    private function loadMaps(): void
    {
        $this->byEntity = $this->byPlace = $this->municipalities = $this->knownIbge = [];
        foreach (Agency::query()->get(['id', 'pntp_entity_id', 'uf', 'municipality_key', 'kind']) as $a) {
            if ($a->pntp_entity_id) {
                $this->byEntity[$a->pntp_entity_id] = $a->id;
            }
            if ($a->municipality_key && in_array($a->kind, ['prefeitura', 'camara'], true)) {
                $this->byPlace[$a->uf.'|'.$a->municipality_key.'|'.$a->kind][] = ['id' => $a->id, 'entity' => $a->pntp_entity_id];
            }
        }
        foreach (Municipality::query()->get(['ibge', 'uf', 'name_key']) as $m) {
            $this->municipalities[$m->uf.'|'.$m->name_key] = $m->ibge;
            $this->knownIbge[$m->ibge] = true;
        }
    }

    private function municipality(Record $r): ?int
    {
        $name = $r->municipality ?? (in_array($r->kind, ['prefeitura', 'camara'], true) ? Kind::municipalityFromName($r->name) : null);
        if (! $name) {
            return null;
        }
        $key = Text::key($name);
        if ($r->ibge && ! isset($this->knownIbge[$r->ibge])) {
            Municipality::create(['ibge' => $r->ibge, 'name' => $name, 'name_key' => $key, 'uf' => $r->uf]);
            $this->knownIbge[$r->ibge] = true;
            $this->municipalities[$r->uf.'|'.$key] = $r->ibge;
        }

        return $r->ibge ?? ($this->municipalities[$r->uf.'|'.$key] ?? null);
    }

    /** @return array{0:int, 1:bool} id do órgão e se foi criado agora */
    private function agency(Record $r, ?int $ibge): array
    {
        $munName = $r->municipality ?? (in_array($r->kind, ['prefeitura', 'camara'], true) ? Kind::municipalityFromName($r->name) : null);
        $munKey = $munName ? Text::key($munName) : null;
        $placeKey = $munKey && in_array($r->kind, ['prefeitura', 'camara'], true) ? $r->uf.'|'.$munKey.'|'.$r->kind : null;

        $id = $r->entityId ? ($this->byEntity[$r->entityId] ?? null) : null;

        if (! $id && $placeKey && isset($this->byPlace[$placeKey])) {
            // Liga pelo município só quando há um único candidato compatível.
            $candidates = array_values(array_filter(
                $this->byPlace[$placeKey],
                fn ($c) => $r->entityId === null || $c['entity'] === null,
            ));
            if (count($candidates) === 1) {
                $id = $candidates[0]['id'];
                if ($r->entityId) {
                    Agency::whereKey($id)->update(['pntp_entity_id' => $r->entityId]);
                    $this->byEntity[$r->entityId] = $id;
                    foreach ($this->byPlace[$placeKey] as &$c) {
                        if ($c['id'] === $id) {
                            $c['entity'] = $r->entityId;
                        }
                    }
                    unset($c);
                }
            }
        }

        $attributes = [
            'name' => mb_substr($r->name, 0, 255),
            'uf' => $r->uf,
            'power' => mb_substr($r->power, 0, 40),
            'sphere' => mb_substr($r->sphere, 0, 20),
            'kind' => $r->kind,
        ];
        if ($ibge) {
            $attributes['municipality_ibge'] = $ibge;
        }
        if ($munKey) {
            $attributes['municipality_key'] = $munKey;
        }

        if ($id) {
            // Os arquivos com código da entidade têm o nome oficial mais recente.
            if ($r->entityId) {
                Agency::whereKey($id)->update($attributes);
            }

            return [$id, false];
        }

        $agency = Agency::create($attributes + ['pntp_entity_id' => $r->entityId]);
        if ($r->entityId) {
            $this->byEntity[$r->entityId] = $agency->id;
        }
        if ($placeKey) {
            $this->byPlace[$placeKey][] = ['id' => $agency->id, 'entity' => $r->entityId];
        }

        return [$agency->id, true];
    }

    /** Atualiza em cada órgão o último ciclo, o nível e a nota, e o nível do ciclo anterior. */
    public function refreshLatest(): void
    {
        $rows = Evaluation::query()->orderBy('agency_id')->orderBy('cycle')
            ->get(['agency_id', 'cycle', 'level', 'transparency_index', 'site']);
        $updates = [];
        foreach ($rows->groupBy('agency_id') as $agencyId => $evals) {
            $last = $evals->last();
            $prev = $evals->count() > 1 ? $evals->get($evals->count() - 2) : null;
            $site = $evals->reverse()->first(fn ($e) => $e->site)?->site;
            $updates[$agencyId] = [
                'latest_cycle' => $last->cycle,
                'latest_level' => $last->level,
                'latest_index' => $last->transparency_index,
                'previous_level' => $prev && $prev->cycle === $last->cycle - 1 ? $prev->level : null,
                'site' => $site,
            ];
        }
        foreach ($updates as $id => $values) {
            Agency::whereKey($id)->update($values);
        }
    }

    public static function cycleFromName(?string $name): ?int
    {
        if ($name && preg_match('/(20[2-9]\d)/', basename($name), $m)) {
            return (int) $m[1];
        }

        return null;
    }

    /** @return array{0:string, 1:bool} caminho da planilha e se é temporária */
    private function resolveSheet(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("Arquivo não encontrado: {$path}");
        }
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'zip') {
            return [$path, false];
        }
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Não foi possível abrir o arquivo ZIP.');
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if (preg_match('#(^|/)avaliacoes_pntp_\d{4}\.xlsx$#i', $entry)) {
                $tmp = tempnam(sys_get_temp_dir(), 'pntp');
                @unlink($tmp);
                $target = $tmp.'-'.basename($entry);
                file_put_contents($target, $zip->getFromIndex($i));
                $zip->close();

                return [$target, true];
            }
        }
        $zip->close();
        throw new RuntimeException('O ZIP não tem a planilha avaliacoes_pntp_<ano>.xlsx.');
    }
}
