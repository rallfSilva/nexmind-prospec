<?php

namespace App\Http\Controllers;

use App\Crm\Stage;
use App\Models\Agency;
use App\Models\Evaluation;
use App\Models\User;
use App\Pntp\Diagnosis;
use App\Pntp\Kind;
use App\Pntp\LeadScorer;
use App\Pntp\Level;
use App\Pntp\States;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Lista de órgãos com filtros, ficha de cada órgão e exportação para Excel. */
class AgencyController extends Controller
{
    public const SORTS = [
        'pontuacao' => 'Maior pontuação',
        'nota' => 'Menor nota',
        'populacao' => 'Maior população',
        'nome' => 'Nome',
    ];

    public const SITUATIONS = [
        'leads' => 'Sem selo (todos os leads)',
        'abaixo' => 'Avaliados abaixo da Prata',
        'perdeu' => 'Perderam o selo',
        'sem_nota' => 'Sem nota no último ciclo',
        'todos' => 'Todos, inclusive com selo',
    ];

    public const PORTFOLIOS = [
        '' => 'Todos',
        'livres' => 'Livres (sem responsável)',
        'minha' => 'Minha carteira',
        'funil' => 'Já no funil',
    ];

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $agencies = $this->query($filters)->paginate(50)->withQueryString();

        return view('agencies.index', [
            'agencies' => $agencies,
            'filters' => $filters,
            'latestCycle' => Evaluation::max('cycle'),
            'states' => States::NAMES,
            'kinds' => Kind::LABELS,
            'levels' => array_reverse(array_keys(Level::ORDER)),
            'sorts' => self::SORTS,
            'situations' => self::SITUATIONS,
            'portfolios' => self::PORTFOLIOS,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $query = $this->query($filters);
        $name = 'orgaos-pntp-'.now()->format('Y-m-d-His').'.xlsx';

        return response()->streamDownload(function () use ($query) {
            $writer = new Writer;
            $writer->openToFile('php://output');
            $bold = (new Style)->setFontBold();
            $writer->addRow(Row::fromValues(['UF', 'Município', 'Órgão', 'Tipo', 'Nível atual', 'Nota atual (%)', 'Ciclo', 'Nível anterior', 'Pontuação', 'Motivos', 'População', 'Site', 'Código PNTP', 'IBGE', 'Etapa no funil', 'Responsável'], $bold));
            $labels = array_map(fn ($r) => $r['label'], LeadScorer::RULES);
            $query->chunk(1000, function ($rows) use ($writer, $labels) {
                foreach ($rows as $a) {
                    $reasons = collect($a->orderedReasons())->map(fn ($pts, $key) => ($labels[$key] ?? $key)." (+{$pts})")->implode('; ');
                    $writer->addRow(Row::fromValues([
                        $a->uf, $a->municipality_name, $a->name, $a->kindLabel(), $a->latest_level, $a->latest_index, $a->latest_cycle,
                        $a->previous_level, $a->lead_score, $reasons, $a->population, $a->site, $a->pntp_entity_id, $a->municipality_ibge,
                        $a->crm_stage ? Stage::label($a->crm_stage) : null, $a->owner_name,
                    ]));
                }
            });
            $writer->close();
        }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function show(Agency $agency): View
    {
        $agency->load(['evaluations', 'municipality', 'opportunity.owner', 'contacts', 'reminders.user']);
        $user = request()->user();

        $diagnosis = app(Diagnosis::class)->build($agency);

        return view('agencies.show', [
            'dimensions' => $diagnosis['dimensions'],
            'answersCycle' => $diagnosis['answersCycle'],
            'activities' => $agency->activities()->with('user:id,name')->limit(100)->get(),
            'canWork' => $user->canWork($agency),
            'sellers' => $user->canManageData() ? User::where('active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'agency' => $agency,
            'sibling' => $agency->sibling(),
            'rules' => LeadScorer::RULES,
            'latestCycle' => Evaluation::max('cycle'),
        ]);
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        $levels = array_values(array_intersect((array) $request->query('nivel', []), array_keys(Level::ORDER)));

        return [
            'uf' => array_key_exists((string) $request->query('uf'), States::NAMES) ? (string) $request->query('uf') : '',
            'q' => Str::limit(trim((string) $request->query('q', '')), 80, ''),
            'tipo' => array_key_exists((string) $request->query('tipo'), Kind::LABELS) ? (string) $request->query('tipo') : '',
            'nivel' => $levels,
            'situacao' => array_key_exists((string) $request->query('situacao'), self::SITUATIONS) ? (string) $request->query('situacao') : 'leads',
            'pontuacao_min' => max(0, min(100, (int) $request->query('pontuacao_min', 0))),
            'carteira' => array_key_exists((string) $request->query('carteira'), self::PORTFOLIOS) ? (string) $request->query('carteira') : '',
            'ordem' => array_key_exists((string) $request->query('ordem'), self::SORTS) ? (string) $request->query('ordem') : 'pontuacao',
        ];
    }

    /** @param array<string, mixed> $f */
    private function query(array $f): Builder
    {
        $latest = Evaluation::max('cycle');
        $q = Agency::query()
            ->leftJoin('municipalities', 'municipalities.ibge', '=', 'agencies.municipality_ibge')
            ->leftJoin('opportunities', 'opportunities.agency_id', '=', 'agencies.id')
            ->leftJoin('users as owners', 'owners.id', '=', 'opportunities.user_id')
            ->select('agencies.*', 'municipalities.name as municipality_name', 'municipalities.population as population', 'opportunities.stage as crm_stage', 'owners.name as owner_name');

        match ($f['situacao']) {
            'leads' => $q->whereNotNull('agencies.lead_score'),
            'abaixo' => $q->where('agencies.latest_cycle', $latest)->whereIn('agencies.latest_level', Level::BELOW_SILVER),
            'perdeu' => $q->where('agencies.latest_cycle', $latest)->whereIn('agencies.latest_level', Level::BELOW_SILVER)->whereIn('agencies.previous_level', Level::SEALS),
            'sem_nota' => $q->whereNotNull('agencies.lead_score')->where(fn ($w) => $w->where('agencies.latest_cycle', '<', $latest)->orWhere('agencies.latest_level', Level::NOT_EVALUATED)),
            default => $q->whereNotNull('agencies.pntp_entity_id'),
        };
        match ($f['carteira']) {
            'livres' => $q->whereNull('opportunities.user_id'),
            'minha' => $q->where('opportunities.user_id', request()->user()->id),
            'funil' => $q->whereNotNull('opportunities.id'),
            default => null,
        };
        if ($f['uf']) {
            $q->where('agencies.uf', $f['uf']);
        }
        if ($f['tipo']) {
            $q->where('agencies.kind', $f['tipo']);
        }
        if ($f['nivel']) {
            $q->whereIn('agencies.latest_level', $f['nivel']);
        }
        if ($f['pontuacao_min'] > 0) {
            $q->where('agencies.lead_score', '>=', $f['pontuacao_min']);
        }
        if ($f['q'] !== '') {
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']).'%';
            $q->where(fn ($w) => $w->where('agencies.name', 'like', $term)->orWhere('municipalities.name', 'like', $term));
        }

        return match ($f['ordem']) {
            'nota' => $q->orderByRaw('agencies.latest_index is null')->orderBy('agencies.latest_index')->orderBy('agencies.name'),
            'populacao' => $q->orderByRaw('municipalities.population is null')->orderByDesc('municipalities.population')->orderBy('agencies.name'),
            'nome' => $q->orderBy('agencies.name'),
            default => $q->orderByRaw('agencies.lead_score is null')->orderByDesc('agencies.lead_score')->orderByDesc('municipalities.population')->orderBy('agencies.name'),
        };
    }
}
