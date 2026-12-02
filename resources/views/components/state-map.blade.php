@props(['states'])
{{-- Mapa em grade: cada estado é um quadrado na posição aproximada do mapa do Brasil. A cor mostra a % de avaliados abaixo da Prata. --}}
@php
    $grid = [
        'RR' => [2, 0], 'AP' => [3, 0],
        'AM' => [1, 1], 'PA' => [2, 1], 'MA' => [3, 1], 'CE' => [4, 1], 'RN' => [5, 1],
        'AC' => [0, 2], 'RO' => [1, 2], 'TO' => [2, 2], 'PI' => [3, 2], 'PE' => [4, 2], 'PB' => [5, 2],
        'MT' => [1, 3], 'GO' => [2, 3], 'BA' => [3, 3], 'SE' => [4, 3], 'AL' => [5, 3],
        'MS' => [1, 4], 'DF' => [2, 4], 'MG' => [3, 4], 'ES' => [4, 4],
        'SP' => [2, 5], 'RJ' => [3, 5],
        'PR' => [2, 6],
        'SC' => [2, 7],
        'RS' => [2, 8],
    ];
    $byUf = collect($states)->keyBy('uf');
    $s = 64; $g = 6;
@endphp
<svg class="map" viewBox="0 0 {{ 6 * ($s + $g) }} {{ 9 * ($s + $g) }}" role="img" aria-label="Mapa do Brasil por estado: percentual de órgãos avaliados abaixo do selo Prata">
    @foreach ($grid as $uf => [$c, $r])
        @php($row = $byUf->get($uf))
        @php($pct = $row && $row['evaluated'] ? $row['below'] / $row['evaluated'] : null)
        <a href="{{ route('agencies.index', ['uf' => $uf]) }}" aria-label="{{ \App\Pntp\States::NAMES[$uf] }}: {{ $row ? $row['below'] : 0 }} órgãos abaixo da Prata{{ $pct !== null ? ', '.round($pct * 100).'% dos avaliados' : '' }}">
            <rect x="{{ $c * ($s + $g) }}" y="{{ $r * ($s + $g) }}" width="{{ $s }}" height="{{ $s }}" rx="8" class="tile" style="fill-opacity:{{ $pct !== null ? round(0.15 + 0.85 * $pct, 2) : 0.05 }}"><title>{{ \App\Pntp\States::NAMES[$uf] }}: {{ $row ? number_format($row['below'], 0, ',', '.') : 0 }} abaixo da Prata{{ $pct !== null ? ' ('.round($pct * 100).'%)' : '' }}</title></rect>
            <text x="{{ $c * ($s + $g) + $s / 2 }}" y="{{ $r * ($s + $g) + 26 }}" text-anchor="middle" @class(['uf', 'on-dark' => $pct !== null && $pct >= 0.55])>{{ $uf }}</text>
            <text x="{{ $c * ($s + $g) + $s / 2 }}" y="{{ $r * ($s + $g) + 46 }}" text-anchor="middle" @class(['cnt', 'on-dark' => $pct !== null && $pct >= 0.55])>{{ $pct !== null ? round($pct * 100).'%' : '—' }}</text>
        </a>
    @endforeach
</svg>
