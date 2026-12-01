<x-layouts.app title="Funil">
    <header class="head row-between">
        <div>
            <h1>Funil de vendas</h1>
            <p class="muted">Para colocar um órgão no funil, abra a ficha dele e use "Adicionar à minha carteira".</p>
        </div>
        <form method="GET" class="inline-form" aria-label="Filtros do funil">
            @if ($sellers->isNotEmpty())
                <div class="field">
                    <label for="vendedor">Carteira</label>
                    <select class="inp" id="vendedor" name="vendedor">
                        <option value="">Todos</option>
                        <option value="sem" @selected($owner === 'sem')>Sem responsável</option>
                        @foreach ($sellers as $s)<option value="{{ $s->id }}" @selected($owner === (string) $s->id)>{{ $s->name }}</option>@endforeach
                    </select>
                </div>
            @endif
            <label class="check"><input type="checkbox" name="fechadas" value="1" @checked($showClosed)> Mostrar ganhos e perdidos</label>
            <button class="btn" type="submit">Aplicar</button>
        </form>
    </header>

    <div class="board" role="list">
        @foreach ($columns as $col)
            <section class="col st-{{ $col['key'] }}" role="listitem" aria-labelledby="col-{{ $col['key'] }}">
                <header>
                    <h2 id="col-{{ $col['key'] }}">{{ $col['label'] }}</h2>
                    <span class="count">{{ $col['items']->count() }}</span>
                </header>
                @php($sum = $col['items']->sum('value'))
                @if ($sum > 0)<p class="small">R$ {{ number_format($sum, 0, ',', '.') }}</p>@endif
                @forelse ($col['items'] as $o)
                    @php($rem = $nextReminders[$o->agency_id] ?? null)
                    <article class="card">
                        <a href="{{ route('agencies.show', $o->agency_id) }}"><b>{{ $o->agency->name }}</b></a>
                        <span class="small">{{ $o->agency->uf }} · <x-level :level="$o->agency->latest_level" />@if ($o->agency->lead_score !== null) · <span class="score s{{ intdiv(min(99, $o->agency->lead_score), 20) }}">{{ $o->agency->lead_score }}</span>@endif</span>
                        <span class="small">{{ $o->owner?->name ?? 'Sem responsável' }}@if ($o->value) · R$ {{ number_format($o->value, 0, ',', '.') }}@endif</span>
                        @if ($rem)<span @class(['small', 'due', 'late' => $rem->due_at->isPast()])>{{ $rem->due_at->format('d/m') }}: {{ \Illuminate\Support\Str::limit($rem->title, 40) }}</span>@endif
                        @if (! \App\Crm\Stage::isClosed($o->stage) && auth()->user()->canWork($o->agency))
                            <form method="POST" action="{{ route('pipeline.move', $o) }}" class="move">
                                @csrf @method('PATCH')
                                <label class="sr" for="mv-{{ $o->id }}">Mover {{ $o->agency->name }}</label>
                                <select class="inp" id="mv-{{ $o->id }}" name="stage">
                                    @foreach (\App\Crm\Stage::LABELS as $key => $label)
                                        @continue($key === 'perdido')
                                        <option value="{{ $key }}" @selected($o->stage === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button class="btn" type="submit">Mover</button>
                            </form>
                        @endif
                    </article>
                @empty
                    <p class="small empty-col">Nenhum órgão nesta etapa.</p>
                @endforelse
            </section>
        @endforeach
    </div>
    <p class="note">Para marcar como perdido, use a ficha do órgão: lá o motivo da perda é obrigatório.</p>
</x-layouts.app>
