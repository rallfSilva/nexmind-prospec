<x-layouts.app title="Pontuação">
    <header class="head">
        <h1>Pontuação do lead</h1>
        <p class="muted">Cada órgão sem selo no ciclo mais recente soma os pesos das regras em que se encaixa, até 100. Ajuste os pesos para mudar quem aparece primeiro na lista.</p>
    </header>
    @if ($errors->any())<div class="alert" role="alert">{{ $errors->first() }}</div>@endif

    <div class="grid2">
        <form method="POST" action="{{ route('score.update') }}" class="panel stack">
            @csrf @method('PUT')
            <h2>Pesos</h2>
            @foreach ($rules as $key => $rule)
                <div class="weight">
                    <div><label for="w-{{ $key }}"><b>{{ $rule['label'] }}</b></label><span class="small">{{ $rule['help'] }}</span></div>
                    <input class="inp" id="w-{{ $key }}" name="pesos[{{ $key }}]" type="number" min="0" max="100" value="{{ old('pesos.'.$key, $weights[$key]) }}">
                </div>
            @endforeach
            <button class="btn btn-primary" type="submit">Salvar e recalcular</button>
        </form>
        <section class="panel">
            <h2>Órgãos por faixa de pontuação</h2>
            @php($max = max(1, $distribution->max('total')))
            <ul class="bars">
                @foreach ($distribution as $row)
                    <li><span class="lbl">{{ $row['range'] }}</span><span class="bar"><i style="width:{{ round($row['total'] / $max * 100, 1) }}%"></i></span><span class="num">{{ number_format($row['total'], 0, ',', '.') }}</span></li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('score.reset') }}" style="margin-top:16px">@csrf
                <button class="btn" type="submit">Voltar aos pesos padrão</button>
            </form>
        </section>
    </div>
</x-layouts.app>
