@props(['level'])
@php($class = match (true) {
    \App\Pntp\Level::hasSeal($level) => 'seal',
    $level === 'Elevado' => 'near',
    in_array($level, ['Inicial', 'Inexistente'], true) => 'crit',
    $level === \App\Pntp\Level::NOT_EVALUATED || $level === null => 'none',
    default => 'mid',
})
<span class="lvl {{ $class }}">{{ $level ?? '—' }}</span>
