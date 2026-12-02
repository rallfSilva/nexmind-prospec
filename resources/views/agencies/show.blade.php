<x-layouts.app :title="$agency->name">
    @php($evals = $agency->evaluations)
    @php($points = $evals->filter(fn ($e) => $e->evaluated && $e->transparency_index !== null)->values())
    <header class="head row-between">
        <div>
        <p class="small"><a href="{{ route('agencies.index') }}">← Órgãos</a></p>
        <h1>{{ $agency->name }}</h1>
        <p class="muted">
            {{ $agency->kindLabel() }} · {{ $agency->municipality?->name ? $agency->municipality->name.' · ' : '' }}{{ \App\Pntp\States::NAMES[$agency->uf] ?? $agency->uf }}
            @if ($agency->municipality?->population) · {{ number_format($agency->municipality->population, 0, ',', '.') }} habitantes (IBGE {{ $agency->municipality->population_year }})@endif
        </p>
        </div>
        <div class="actions-row">
            <a class="btn" href="{{ route('agencies.diagnosis', $agency) }}" target="_blank" rel="noopener"><x-icon name="file-text" width="16" height="16" />Ver diagnóstico em PDF</a>
            <a class="btn btn-primary" href="{{ route('agencies.diagnosis', [$agency, 'baixar' => 1]) }}"><x-icon name="download" width="16" height="16" />Baixar</a>
        </div>
    </header>

    <section class="kpis">
        <div class="kpi accent"><span>Pontuação do lead</span><b class="num">{{ $agency->lead_score ?? '—' }}</b><small>{{ $agency->lead_score === null ? 'tem selo no último ciclo' : 'de 0 a 100' }}</small></div>
        <div class="kpi"><span>Nível em {{ $agency->latest_cycle }}</span><b><x-level :level="$agency->latest_level" /></b><small>{{ $agency->previous_level ? 'antes: '.$agency->previous_level : 'sem nível no ciclo anterior' }}</small></div>
        <div class="kpi"><span>Nota</span><b class="num">{{ $agency->latest_index !== null ? number_format($agency->latest_index, 1, ',', '.').'%' : '—' }}</b><small>selo a partir de 75% com todos os essenciais</small></div>
        <div class="kpi"><span>Portal atual</span>@if ($agency->site)<a class="site" href="{{ $agency->site }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit(preg_replace('#^https?://(www\.)?#', '', $agency->site), 34) }}</a>@else<b>—</b>@endif<small>informado ao PNTP</small></div>
    </section>

    @include('agencies._crm')

    <div class="grid2">
        <section class="panel">
            <h2>Por que abordar</h2>
            @if ($agency->score_reasons)
                <ul class="reasons">
                    @foreach ($agency->orderedReasons() as $key => $pts)
                        <li><span class="pts">+{{ $pts }}</span><div><b>{{ $rules[$key]['label'] ?? $key }}</b><span>{{ $rules[$key]['help'] ?? '' }}</span></div></li>
                    @endforeach
                </ul>
            @elseif ($agency->lead_score === null)
                <p class="muted">Este órgão tem selo no ciclo mais recente, por isso não entra na prospecção.</p>
            @else
                <p class="muted">Nenhum critério de prioridade além do nível atual.</p>
            @endif
            @if ($sibling)
                <div class="sib">
                    <span class="small">{{ $agency->kind === 'prefeitura' ? 'Câmara' : 'Prefeitura' }} do mesmo município</span>
                    <a href="{{ route('agencies.show', $sibling) }}"><b>{{ $sibling->name }}</b></a>
                    <span><x-level :level="$sibling->latest_level" /> @if ($sibling->latest_index !== null) {{ number_format($sibling->latest_index, 1, ',', '.') }}% @endif @if ($sibling->lead_score !== null) · pontuação {{ $sibling->lead_score }} @endif</span>
                </div>
            @endif
        </section>

        <section class="panel">
            <h2>Nota em cada ciclo</h2>
            @if ($points->count() >= 1)
                @php($w = 520) @php($h = 220) @php($l = 44) @php($r = 16) @php($t = 16) @php($b = 34)
                @php($cycles = $evals->pluck('cycle'))
                @php($x = fn ($c) => $cycles->count() > 1 ? $l + ($c - $cycles->min()) / max(1, $cycles->max() - $cycles->min()) * ($w - $l - $r) : $l + ($w - $l - $r) / 2)
                @php($y = fn ($v) => $t + (100 - $v) / 100 * ($h - $t - $b))
                <svg class="chart" viewBox="0 0 {{ $w }} {{ $h }}" role="img" aria-label="Nota de transparência por ciclo">
                    @foreach ([0, 25, 50, 75, 100] as $tick)
                        <line x1="{{ $l }}" x2="{{ $w - $r }}" y1="{{ $y($tick) }}" y2="{{ $y($tick) }}" class="{{ $tick === 75 ? 'ref' : 'grid' }}"/>
                        <text x="{{ $l - 8 }}" y="{{ $y($tick) + 4 }}" text-anchor="end" class="axis">{{ $tick }}%</text>
                    @endforeach
                    <text x="{{ $w - $r }}" y="{{ $y(75) - 6 }}" text-anchor="end" class="axis">linha do selo (75%)</text>
                    @foreach ($cycles as $c)
                        <text x="{{ $x($c) }}" y="{{ $h - 10 }}" text-anchor="middle" class="axis">{{ $c }}</text>
                    @endforeach
                    @if ($points->count() > 1)
                        <polyline class="line" points="{{ $points->map(fn ($p) => round($x($p->cycle), 1).','.round($y($p->transparency_index), 1))->implode(' ') }}"/>
                    @endif
                    @foreach ($points as $p)
                        <circle cx="{{ $x($p->cycle) }}" cy="{{ $y($p->transparency_index) }}" r="5" class="dot"><title>{{ $p->cycle }}: {{ number_format($p->transparency_index, 1, ',', '.') }}% ({{ $p->level }})</title></circle>
                        <text x="{{ $x($p->cycle) }}" y="{{ $y($p->transparency_index) - 10 }}" text-anchor="middle" class="val">{{ number_format($p->transparency_index, 0, ',', '.') }}</text>
                    @endforeach
                </svg>
            @else
                <p class="muted">Ainda sem nota em nenhum ciclo.</p>
            @endif
        </section>
    </div>

    @if ($dimensions->isNotEmpty())
        <section class="panel">
            <h2>Atendimento por dimensão no ciclo {{ $answersCycle }}</h2>
            <ul class="bars dims">
                @foreach ($dimensions as $d)
                    <li><span>{{ $d->name }}</span><span class="track"><span @class(['fill', 'low' => $d->pct < 30, 'mid' => $d->pct >= 30 && $d->pct < 75]) style="width: {{ max(1, $d->pct) }}%"></span></span><b class="num">{{ $d->pct }}%</b></li>
                @endforeach
            </ul>
            <p class="note">Itens da matriz do PNTP atendidos na avaliação final. A lista do que falta publicar está no diagnóstico em PDF.</p>
        </section>
    @endif

    <section class="panel">
        <h2>Histórico no PNTP</h2>
        <div class="tbl">
            <table>
                <thead><tr><th scope="col">Ciclo</th><th scope="col">Nível</th><th scope="col" class="r">Nota</th><th scope="col" class="r">Essenciais</th><th scope="col">Validada pelo TCE</th><th scope="col">Rótulo original</th></tr></thead>
                <tbody>
                    @foreach ($evals->sortByDesc('cycle') as $e)
                        <tr>
                            <td><b>{{ $e->cycle }}</b></td>
                            <td><x-level :level="$e->level" /></td>
                            <td class="r num">{{ $e->transparency_index !== null ? number_format($e->transparency_index, 1, ',', '.').'%' : '—' }}</td>
                            <td class="r num">{{ $e->essentials !== null ? number_format($e->essentials, 1, ',', '.').'%' : '—' }}</td>
                            <td>{{ $e->validated === null ? '—' : ($e->validated ? 'Sim' : 'Não') }}</td>
                            <td class="small">{{ $e->level_raw }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="note">Fonte: dados abertos do PNTP (Atricon). Código da entidade: {{ $agency->pntp_entity_id ?? 'sem código (só 2022)' }}.</p>
    </section>
</x-layouts.app>
