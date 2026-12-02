<x-layouts.app title="Carteiras">
    <header class="head">
        <h1>Carteiras por vendedor</h1>
        <p class="muted">Oportunidades em cada etapa, valor em negociação, vendas ganhas e lembretes atrasados.</p>
    </header>
    <section class="panel">
        <div class="tbl">
            <table>
                <thead><tr>
                    <th scope="col">Vendedor</th>
                    @foreach ($stages as $label)<th scope="col" class="r">{{ $label }}</th>@endforeach
                    <th scope="col" class="r">Em aberto (R$)</th><th scope="col" class="r">Ganho (R$)</th>
                    <th scope="col" class="r">Lembretes atrasados</th><th scope="col">Última atividade</th>
                </tr></thead>
                <tbody>
                    @foreach ($rows->push($unassigned) as $row)
                        <tr>
                            <td>
                                @if ($row['id'])
                                    <a href="{{ route('pipeline.index', ['vendedor' => $row['id']]) }}"><b>{{ $row['name'] }}</b></a><br><span class="small">{{ $row['role'] }}</span>
                                @else
                                    <a href="{{ route('pipeline.index', ['vendedor' => 'sem']) }}"><b>{{ $row['name'] }}</b></a>
                                @endif
                            </td>
                            @foreach ($row['stages'] as $n)<td class="r num">{{ $n ?: '·' }}</td>@endforeach
                            <td class="r num">{{ number_format($row['pipeline_value'], 0, ',', '.') }}</td>
                            <td class="r num">{{ number_format($row['won_value'], 0, ',', '.') }}</td>
                            <td class="r num">@if ($row['id'] && $row['overdue'])<a class="late" href="{{ route('agenda', ['vendedor' => $row['id']]) }}">{{ $row['overdue'] }}</a>@else{{ $row['overdue'] ?: '·' }}@endif</td>
                            <td>{{ $row['last_activity']?->format('d/m/Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
