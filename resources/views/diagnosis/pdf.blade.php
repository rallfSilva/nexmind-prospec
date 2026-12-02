@php
    $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('img/nexmind-logo-escura.png')));
    $fmt = fn ($v, $d = 1) => $v === null ? '—' : number_format($v, $d, ',', '.');
    $state = \App\Pntp\States::NAMES[$agency->uf] ?? $agency->uf;
    $kindPlural = ['prefeitura' => 'prefeituras', 'camara' => 'câmaras municipais', 'consorcio' => 'consórcios', 'estatal' => 'estatais', 'outro' => 'órgãos do mesmo tipo'][$agency->kind] ?? 'órgãos';
    $hasSeal = $latest && \App\Pntp\Level::hasSeal($latest->level);
    $failedCount = $failed->flatten(1)->sum(fn ($c) => count($c->items));
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Diagnóstico de transparência · {{ $agency->name }}</title>
<style>
    @page { margin: 56px 48px 64px 48px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #16232a; line-height: 1.45; }
    h1 { font-size: 19px; margin: 0 0 4px; color: #0b3b3c; }
    h2 { font-size: 13px; margin: 22px 0 8px; color: #0b3b3c; border-bottom: 1.5px solid #167879; padding-bottom: 3px; }
    h3 { font-size: 11px; margin: 14px 0 4px; color: #167879; }
    p { margin: 0 0 6px; }
    .muted { color: #5b6b70; }
    .small { font-size: 8.5px; color: #5b6b70; }
    .top { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    .top td { vertical-align: middle; }
    .tag { display: inline-block; font-size: 8.5px; letter-spacing: .6px; text-transform: uppercase; color: #167879; font-weight: bold; }
    .kpis { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 10px -6px 0; }
    .kpis td { border: 1px solid #dde6e7; border-radius: 6px; padding: 9px 10px; width: 25%; vertical-align: top; }
    .kpis .label { font-size: 8.5px; color: #5b6b70; font-weight: bold; }
    .kpis .value { font-size: 18px; font-weight: bold; color: #0b3b3c; }
    .kpis .accent { border-color: #167879; background: #eef6f6; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { font-size: 8.5px; text-align: left; color: #5b6b70; background: #eef3f3; padding: 5px 6px; }
    table.data td { padding: 5px 6px; border-bottom: 1px solid #dde6e7; vertical-align: top; }
    .r, table.data .r { text-align: right; }
    .bar { background: #eef3f3; height: 8px; width: 100%; border-radius: 4px; }
    .bar div { background: #167879; height: 8px; border-radius: 4px; }
    .bar.low div { background: #b42318; }
    .bar.mid div { background: #f2934a; }
    .crit { margin: 0 0 5px; padding-left: 8px; border-left: 2px solid #dde6e7; page-break-inside: avoid; }
    .crit b { color: #0b3b3c; }
    .items { color: #b42318; font-size: 8.5px; }
    .box { background: #eef6f6; border: 1px solid #cfe3e3; border-radius: 6px; padding: 10px 12px; margin-top: 8px; }
    .foot { position: fixed; bottom: -40px; left: 0; right: 0; font-size: 7.5px; color: #5b6b70; border-top: 1px solid #dde6e7; padding-top: 5px; }
    .foot a { color: #167879; text-decoration: none; }
</style>
</head>
<body>
<div class="foot">
    Diagnóstico gerado em {{ $generatedAt->format('d/m/Y') }} com dados abertos do Programa Nacional de Transparência Pública (PNTP/Atricon). Desenvolvido por NexMind · <a href="https://nexmind.net.br/">nexmind.net.br</a>
</div>

<table class="top">
    <tr>
        <td><span class="tag">Diagnóstico de transparência pública</span></td>
        <td class="r"><a href="https://nexmind.net.br/"><img src="{{ $logo }}" height="26" alt="NexMind"></a></td>
    </tr>
</table>

<h1>{{ $agency->name }}</h1>
<p class="muted">
    {{ $agency->kindLabel() }} · {{ $agency->municipality?->name ? $agency->municipality->name.' · ' : '' }}{{ $state }}
    @if ($agency->municipality?->population) · {{ number_format($agency->municipality->population, 0, ',', '.') }} habitantes (IBGE {{ $agency->municipality->population_year }})@endif
</p>

@if (! $latest)
    <div class="box">Este órgão ainda não tem nota publicada no PNTP. O diagnóstico detalhado fica disponível assim que a Atricon divulgar a avaliação.</div>
@else
    <table class="kpis">
        <tr>
            <td class="accent"><div class="label">Nível no ciclo {{ $latest->cycle }}</div><div class="value">{{ $latest->level }}</div></td>
            <td><div class="label">Índice de transparência</div><div class="value">{{ $fmt($latest->transparency_index) }}%</div></td>
            <td><div class="label">Critérios essenciais atendidos</div><div class="value">{{ $latest->essentials !== null ? $fmt($latest->essentials).'%' : '—' }}</div></td>
            <td><div class="label">Para o selo Prata</div><div class="value">{{ $hasSeal ? 'Tem selo' : ($gap > 0 ? '+'.$fmt($gap).' p.p.' : 'Essenciais') }}</div></td>
        </tr>
    </table>

    <h2>Resumo</h2>
    <p>
        No ciclo {{ $latest->cycle }} do PNTP, {{ $agency->name }} obteve índice de <b>{{ $fmt($latest->transparency_index) }}%</b>
        e ficou no nível <b>{{ $latest->level }}</b>.
        @if ($hasSeal)
            O órgão tem selo de qualidade em transparência.
        @elseif ($gap > 0)
            Para alcançar o selo Prata são necessários pelo menos 75% de índice e 100% dos critérios essenciais: faltam {{ $fmt($gap) }} pontos percentuais no índice.
        @else
            O índice já passa de 75%, mas o selo exige 100% dos critérios essenciais
            @if ($latest->essentials !== null) (hoje em {{ $fmt($latest->essentials) }}%)@endif.
        @endif
    </p>
    @if ($benchmark && $benchmark['state_count'] > 1)
        <p>
            Entre as {{ $benchmark['state_count'] }} {{ $kindPlural }} avaliadas em {{ $state }}, a média foi de {{ $fmt($benchmark['state_avg']) }}%
            @if ($benchmark['state_rank']) e este órgão ficou na <b>{{ $benchmark['state_rank'] }}ª posição</b>@endif;
            {{ $benchmark['state_seals'] }} delas conquistaram selo. A média nacional das {{ number_format($benchmark['country_count'], 0, ',', '.') }} {{ $kindPlural }} foi de {{ $fmt($benchmark['country_avg']) }}%.
        </p>
    @endif

    <h2>Evolução nos ciclos do PNTP</h2>
    <table class="data">
        <thead><tr><th>Ciclo</th><th>Nível</th><th class="r">Índice</th><th class="r">Essenciais</th><th style="width:45%">&nbsp;</th></tr></thead>
        <tbody>
            @foreach ($history as $e)
                <tr>
                    <td><b>{{ $e->cycle }}</b></td>
                    <td>{{ $e->level }}</td>
                    <td class="r">{{ $e->transparency_index !== null ? $fmt($e->transparency_index).'%' : '—' }}</td>
                    <td class="r">{{ $e->essentials !== null ? $fmt($e->essentials).'%' : '—' }}</td>
                    <td>@if ($e->transparency_index !== null)<div @class(['bar', 'low' => $e->transparency_index < 30, 'mid' => $e->transparency_index >= 30 && $e->transparency_index < 75])><div style="width: {{ min(100, max(1, $e->transparency_index)) }}%"></div></div>@endif</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

@if ($dimensions->isNotEmpty())
    <h2>Atendimento por dimensão (ciclo {{ $answersCycle }})</h2>
    <p class="small">Percentual dos itens de avaliação atendidos em cada dimensão da matriz do PNTP, das que mais precisam de atenção para as mais completas.</p>
    <table class="data">
        <thead><tr><th>Dimensão</th><th class="r">Itens atendidos</th><th class="r">%</th><th style="width:38%">&nbsp;</th></tr></thead>
        <tbody>
            @foreach ($dimensions as $d)
                <tr>
                    <td>{{ $d->name }}</td>
                    <td class="r">{{ $d->ok }} de {{ $d->total }}</td>
                    <td class="r"><b>{{ $d->pct }}%</b></td>
                    <td><div @class(['bar', 'low' => $d->pct < 30, 'mid' => $d->pct >= 30 && $d->pct < 75])><div style="width: {{ max(1, $d->pct) }}%"></div></div></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($failed->isNotEmpty())
        <h2>O que falta publicar ({{ $failedCount }} itens)</h2>
        <p class="small">Critérios da matriz do PNTP com algum item não atendido na avaliação final do ciclo {{ $answersCycle }}. Entre parênteses, o aspecto avaliado que não foi atendido.</p>
        @foreach ($failed as $dimension => $criteria)
            <h3>{{ $dimension }}</h3>
            @foreach ($criteria as $c)
                <div class="crit"><b>{{ $c->code }}</b> {{ $c->text }} <span class="items">({{ implode(', ', $c->items) }})</span></div>
            @endforeach
        @endforeach
    @endif
@endif

<h2>Como a NexMind pode ajudar</h2>
<div class="box">
    <p>O <b>NexMind Transparência</b> é um portal da transparência organizado pela matriz de critérios do PNTP: cada item avaliado tem seu lugar, com publicação simples pela equipe do órgão, série histórica, filtros de pesquisa e exportação de relatórios.</p>
    <p style="margin:0">Podemos apresentar, item por item, como o portal resolve as pendências listadas neste diagnóstico antes do próximo ciclo de avaliação.</p>
</div>
<p style="margin-top:10px">
    <b>{{ $consultant->name }}</b> · NexMind<br>
    <span class="muted">{{ $consultant->email }} · <a href="https://nexmind.net.br/" style="color:#167879">nexmind.net.br</a></span>
</p>
<p class="small" style="margin-top:12px">Fonte: dados abertos do PNTP, publicados pela Atricon em pntp.atricon.org.br/dados-abertos. Os números deste documento são os da avaliação oficial e não foram alterados.</p>
</body>
</html>
