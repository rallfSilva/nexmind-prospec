<x-layouts.app title="Painel">
    <header class="head row-between">
        <div>
            <h1>Mercado no ciclo {{ $cycle ?? '—' }} do PNTP</h1>
            <p class="muted">Órgãos avaliados que ficaram abaixo do selo Prata. Fonte: dados abertos da Atricon.</p>
        </div>
        @if ($cycles->count() > 1)
            <form method="GET" class="inline">
                <label for="ciclo" class="muted">Ciclo</label>
                <select class="inp" id="ciclo" name="ciclo" onchange="this.form.submit()">
                    @foreach ($cycles as $c)
                        <option value="{{ $c }}" @selected($c === $cycle)>{{ $c }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn" type="submit">Ver</button></noscript>
            </form>
        @endif
    </header>

    @if (! $cycle)
        <section class="panel empty">
            <h2>Nenhum ciclo importado ainda</h2>
            <p class="muted">Importe a planilha <code>avaliacoes_pntp_&lt;ano&gt;.xlsx</code> dos dados abertos do PNTP para começar.</p>
            @can('manage-data')<a class="btn btn-primary" href="{{ route('imports.index') }}">Importar dados</a>@endcan
        </section>
    @else
        <section class="kpis" aria-label="Resumo">
            <div class="kpi accent"><span>Abaixo da Prata</span><b class="num">{{ number_format($below, 0, ',', '.') }}</b><small>{{ $evaluated ? number_format($below / $evaluated * 100, 0, ',', '.') : 0 }}% dos {{ number_format($evaluated, 0, ',', '.') }} avaliados</small></div>
            <div class="kpi"><span>Perderam o selo</span><b class="num">{{ number_format($lostSeal, 0, ',', '.') }}</b><small>tinham selo em {{ $cycle - 1 }}</small></div>
            <div class="kpi"><span>Em Elevado</span><b class="num">{{ number_format($levels['Elevado'], 0, ',', '.') }}</b><small>nota de 75% ou mais, sem selo</small></div>
            <div class="kpi"><span>Sem nota no ciclo</span><b class="num">{{ number_format($notEvaluated, 0, ',', '.') }}</b><small>listados, mas não avaliados</small></div>
        </section>

        <div class="grid2">
            <section class="panel">
                <h2>Órgãos por nível</h2>
                @php($max = max(1, $levels->max()))
                <ul class="bars">
                    @foreach ($levels as $level => $total)
                        <li @class(['seal' => \App\Pntp\Level::hasSeal($level)])>
                            <span class="lbl">{{ $level }}</span>
                            <span class="bar"><i style="width:{{ round($total / $max * 100, 1) }}%"></i></span>
                            <span class="num">{{ number_format($total, 0, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="note">Em cinza, os níveis com selo (fora da prospecção).</p>
            </section>
            <section class="panel">
                <h2>Abaixo da Prata, por tipo de órgão</h2>
                @php($maxK = max(1, $byKind->max('total')))
                <ul class="bars">
                    @foreach ($byKind as $row)
                        <li>
                            <span class="lbl">{{ $row['label'] }}</span>
                            <span class="bar"><i style="width:{{ round($row['total'] / $maxK * 100, 1) }}%"></i></span>
                            <span class="num">{{ number_format($row['total'], 0, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <section class="panel">
            <h2>Por estado</h2>
            <div class="state-wrap">
                <figure class="map-fig">
                    <x-state-map :states="$byState" />
                    <figcaption class="note">Cor mais forte: maior parte dos órgãos avaliados abaixo da Prata. Clique num estado para ver os órgãos.</figcaption>
                </figure>
                <div class="tbl">
                    <table>
                        <thead><tr><th scope="col">Estado</th><th scope="col" class="r">Avaliados</th><th scope="col" class="r">Abaixo da Prata</th><th scope="col" class="r">%</th></tr></thead>
                        <tbody>
                            @foreach ($byState as $s)
                                <tr>
                                    <td><a href="{{ route('agencies.index', ['uf' => $s['uf']]) }}"><b>{{ $s['uf'] }}</b> · {{ $s['name'] }}</a></td>
                                    <td class="r num">{{ number_format($s['evaluated'], 0, ',', '.') }}</td>
                                    <td class="r num">{{ number_format($s['below'], 0, ',', '.') }}</td>
                                    <td class="r num">{{ $s['evaluated'] ? number_format($s['below'] / $s['evaluated'] * 100, 0, ',', '.') : 0 }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
        @if ($lastImport)
            <p class="note">Última importação: ciclo {{ $lastImport->cycle }}, em {{ $lastImport->created_at->format('d/m/Y H:i') }}.</p>
        @endif
    @endif
</x-layouts.app>
