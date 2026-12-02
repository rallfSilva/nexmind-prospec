<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\ImportRun;
use App\Pntp\Kind;
use App\Pntp\Level;
use App\Pntp\States;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Painel inicial: o tamanho do mercado no ciclo escolhido. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $cycles = Evaluation::query()->distinct()->orderByDesc('cycle')->pluck('cycle');
        $cycle = (int) $request->query('ciclo', $cycles->first());
        if (! $cycles->contains($cycle)) {
            $cycle = $cycles->first();
        }

        $base = fn () => Evaluation::query()->where('cycle', $cycle);
        $levels = $base()->selectRaw('level, count(*) as total')->groupBy('level')->pluck('total', 'level');
        $evaluated = $levels->except(Level::NOT_EVALUATED)->sum();
        $below = $levels->only(Level::BELOW_SILVER)->sum();

        $byKind = $base()->join('agencies', 'agencies.id', '=', 'evaluations.agency_id')
            ->whereIn('evaluations.level', Level::BELOW_SILVER)
            ->selectRaw('agencies.kind, count(*) as total')->groupBy('agencies.kind')->pluck('total', 'kind');

        $byState = $base()->join('agencies', 'agencies.id', '=', 'evaluations.agency_id')
            ->where('evaluations.evaluated', true)
            ->selectRaw('agencies.uf, count(*) as total_evaluated, sum(case when evaluations.level in (?,?,?,?,?) then 1 else 0 end) as total_below', Level::BELOW_SILVER)
            ->groupBy('agencies.uf')->get()
            ->map(fn ($r) => ['uf' => $r->uf, 'name' => States::NAMES[$r->uf] ?? $r->uf, 'evaluated' => (int) $r->total_evaluated, 'below' => (int) $r->total_below])
            ->sortByDesc('below')->values();

        $lostSeal = $cycle ? Evaluation::query()->from('evaluations as cur')
            ->join('evaluations as prev', fn ($j) => $j->on('prev.agency_id', '=', 'cur.agency_id')->where('prev.cycle', $cycle - 1))
            ->where('cur.cycle', $cycle)->whereIn('prev.level', Level::SEALS)->whereIn('cur.level', Level::BELOW_SILVER)
            ->count() : 0;

        return view('dashboard', [
            'cycles' => $cycles,
            'cycle' => $cycle,
            'levels' => collect(array_reverse(array_keys(Level::ORDER)))->mapWithKeys(fn ($l) => [$l => (int) ($levels[$l] ?? 0)]),
            'notEvaluated' => (int) ($levels[Level::NOT_EVALUATED] ?? 0),
            'evaluated' => $evaluated,
            'below' => $below,
            'byKind' => collect(Kind::LABELS)->map(fn ($label, $kind) => ['label' => $label, 'total' => (int) ($byKind[$kind] ?? 0)])->sortByDesc('total'),
            'byState' => $byState,
            'lostSeal' => $lostSeal,
            'lastImport' => ImportRun::latest('id')->first(),
        ]);
    }
}
