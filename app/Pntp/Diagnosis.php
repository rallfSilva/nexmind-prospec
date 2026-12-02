<?php

namespace App\Pntp;

use App\Models\Agency;
use App\Models\Evaluation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Monta os números do diagnóstico de transparência de um órgão, só com dados do PNTP. */
class Diagnosis
{
    /** @return array<string, mixed> */
    public function build(Agency $agency): array
    {
        $agency->loadMissing(['evaluations', 'municipality']);
        $latest = $agency->evaluations->where('evaluated', true)->sortByDesc('cycle')->first();
        $answersCycle = DB::table('agency_dimension_results')->where('agency_id', $agency->id)->max('cycle');

        return [
            'agency' => $agency,
            'latest' => $latest,
            'history' => $agency->evaluations->sortBy('cycle')->values(),
            'gap' => $latest && $latest->transparency_index !== null ? max(0, round(75 - $latest->transparency_index, 1)) : null,
            'benchmark' => $latest ? $this->benchmark($agency, $latest) : null,
            'answersCycle' => $answersCycle ? (int) $answersCycle : null,
            'dimensions' => $answersCycle ? $this->dimensions($agency, (int) $answersCycle) : collect(),
            'failed' => $answersCycle ? $this->failed($agency, (int) $answersCycle) : collect(),
        ];
    }

    /** Média e posição entre órgãos do mesmo tipo no estado e no país, no mesmo ciclo. */
    private function benchmark(Agency $agency, Evaluation $latest): array
    {
        $base = fn () => Evaluation::query()->join('agencies', 'agencies.id', '=', 'evaluations.agency_id')
            ->where('evaluations.cycle', $latest->cycle)->where('evaluations.evaluated', true)
            ->whereNotNull('evaluations.transparency_index')->where('agencies.kind', $agency->kind);

        $state = $base()->where('agencies.uf', $agency->uf);
        $stateCount = (clone $state)->count();
        $better = (clone $state)->where('evaluations.transparency_index', '>', $latest->transparency_index ?? -1)->count();

        return [
            'state_avg' => round((float) (clone $state)->avg('evaluations.transparency_index'), 1),
            'state_count' => $stateCount,
            'state_rank' => $latest->transparency_index !== null ? $better + 1 : null,
            'state_seals' => (clone $state)->whereIn('evaluations.level', Level::SEALS)->count(),
            'country_avg' => round((float) $base()->avg('evaluations.transparency_index'), 1),
            'country_count' => $base()->count(),
        ];
    }

    private function dimensions(Agency $agency, int $cycle): Collection
    {
        return DB::table('agency_dimension_results as r')
            ->join('pntp_dimensions as d', 'd.id', '=', 'r.dimension_id')
            ->where('r.agency_id', $agency->id)->where('r.cycle', $cycle)
            ->get(['d.id', 'd.name', 'r.items_ok', 'r.items_total'])
            ->map(fn ($r) => (object) ['id' => $r->id, 'name' => $r->name, 'ok' => (int) $r->items_ok, 'total' => (int) $r->items_total,
                'pct' => $r->items_total ? round($r->items_ok / $r->items_total * 100) : 0])
            ->sortBy([['pct', 'asc'], ['id', 'asc']])->values();
    }

    /** Itens não atendidos agrupados por dimensão e critério. */
    private function failed(Agency $agency, int $cycle): Collection
    {
        return DB::table('agency_failed_items as f')
            ->join('pntp_items as i', 'i.id', '=', 'f.item_id')
            ->join('pntp_criteria as c', 'c.id', '=', 'i.criterion_id')
            ->join('pntp_dimensions as d', 'd.id', '=', 'c.dimension_id')
            ->where('f.agency_id', $agency->id)->where('f.cycle', $cycle)
            ->orderBy('d.id')->orderBy('c.id')->orderBy('i.id')
            ->get(['d.id as dim_id', 'd.name as dimension', 'c.id as crit_id', 'c.code', 'c.text', 'i.name as item'])
            ->groupBy('dimension')
            ->map(fn ($rows) => $rows->groupBy('crit_id')->map(fn ($r) => (object) [
                'code' => $r->first()->code, 'text' => $r->first()->text, 'items' => $r->pluck('item')->all(),
            ])->values());
    }
}
