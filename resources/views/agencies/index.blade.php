<x-layouts.app title="Órgãos">
    <header class="head row-between">
        <div>
            <h1>Órgãos</h1>
            <p class="muted">{{ number_format($agencies->total(), 0, ',', '.') }} órgãos encontrados. Ciclo mais recente: {{ $latestCycle ?? '—' }}.</p>
        </div>
        <a class="btn" href="{{ route('agencies.export', request()->query()) }}"><x-icon name="download" width="16" height="16" />Exportar para Excel</a>
    </header>

    <form method="GET" class="panel filters" aria-label="Filtros">
        <div class="field grow">
            <label for="q">Órgão ou município</label>
            <input class="inp" id="q" name="q" value="{{ $filters['q'] }}" placeholder="Ex.: Teresina">
        </div>
        <div class="field">
            <label for="uf">Estado</label>
            <select class="inp" id="uf" name="uf">
                <option value="">Todos</option>
                @foreach ($states as $code => $name)<option value="{{ $code }}" @selected($filters['uf'] === $code)>{{ $code }} · {{ $name }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="tipo">Tipo</label>
            <select class="inp" id="tipo" name="tipo">
                <option value="">Todos</option>
                @foreach ($kinds as $key => $label)<option value="{{ $key }}" @selected($filters['tipo'] === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="situacao">Situação</label>
            <select class="inp" id="situacao" name="situacao">
                @foreach ($situations as $key => $label)<option value="{{ $key }}" @selected($filters['situacao'] === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="carteira">Carteira</label>
            <select class="inp" id="carteira" name="carteira">
                @foreach ($portfolios as $key => $label)<option value="{{ $key }}" @selected($filters['carteira'] === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="pontuacao_min">Pontuação mínima</label>
            <input class="inp" id="pontuacao_min" name="pontuacao_min" type="number" min="0" max="100" value="{{ $filters['pontuacao_min'] ?: '' }}" placeholder="0">
        </div>
        <div class="field">
            <label for="ordem">Ordenar por</label>
            <select class="inp" id="ordem" name="ordem">
                @foreach ($sorts as $key => $label)<option value="{{ $key }}" @selected($filters['ordem'] === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <fieldset class="levels">
            <legend>Nível atual</legend>
            @foreach ($levels as $level)
                <label class="chip"><input type="checkbox" name="nivel[]" value="{{ $level }}" @checked(in_array($level, $filters['nivel'], true))> {{ $level }}</label>
            @endforeach
        </fieldset>
        <div class="actions">
            <button class="btn btn-primary" type="submit"><x-icon name="search" width="16" height="16" />Filtrar</button>
            <a class="linkbtn" href="{{ route('agencies.index') }}">Limpar filtros</a>
        </div>
    </form>

    <section class="panel">
        @if ($agencies->isEmpty())
            <p class="muted">Nenhum órgão com esses filtros.</p>
        @else
            <div class="tbl">
                <table>
                    <thead><tr>
                        <th scope="col" class="r">Pontuação</th><th scope="col">Órgão</th><th scope="col">UF</th><th scope="col">Tipo</th>
                        <th scope="col">Nível</th><th scope="col" class="r">Nota</th><th scope="col">Antes</th><th scope="col" class="r">População</th><th scope="col">Prospecção</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($agencies as $a)
                            <tr>
                                <td class="r">@if ($a->lead_score !== null)<span class="score s{{ intdiv(min(99, $a->lead_score), 20) }}">{{ $a->lead_score }}</span>@else<span class="muted">—</span>@endif</td>
                                <td><a href="{{ route('agencies.show', $a) }}"><b>{{ $a->name }}</b></a>@if ($a->municipality_name && ! str_contains($a->name, $a->municipality_name))<br><span class="small">{{ $a->municipality_name }}</span>@endif</td>
                                <td>{{ $a->uf }}</td>
                                <td>{{ $a->kindLabel() }}</td>
                                <td><x-level :level="$a->latest_level" />@if ($a->latest_cycle !== $latestCycle)<br><span class="small">ciclo {{ $a->latest_cycle }}</span>@endif</td>
                                <td class="r num">{{ $a->latest_index !== null ? number_format($a->latest_index, 1, ',', '.').'%' : '—' }}</td>
                                <td>{{ $a->previous_level ?? '—' }}</td>
                                <td class="r num">{{ $a->population ? number_format($a->population, 0, ',', '.') : '—' }}</td>
                                <td>@if ($a->crm_stage)<span class="stage st-{{ $a->crm_stage }}">{{ \App\Crm\Stage::label($a->crm_stage) }}</span><br><span class="small">{{ $a->owner_name ?? 'sem responsável' }}</span>@else<span class="small">livre</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $agencies->links('pagination') }}
        @endif
    </section>
</x-layouts.app>
