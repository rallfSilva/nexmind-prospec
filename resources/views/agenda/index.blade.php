<x-layouts.app title="Agenda">
    <header class="head row-between">
        <div>
            <h1>Agenda{{ $who->id !== auth()->id() ? ' de '.$who->name : '' }}</h1>
            <p class="muted">Lembretes criados na ficha de cada órgão.</p>
        </div>
        @if ($sellers->isNotEmpty())
            <form method="GET" class="inline-form">
                <div class="field">
                    <label for="vendedor">Ver agenda de</label>
                    <select class="inp" id="vendedor" name="vendedor">
                        @foreach ($sellers as $s)<option value="{{ $s->id }}" @selected($who->id === $s->id)>{{ $s->name }}</option>@endforeach
                    </select>
                </div>
                <button class="btn" type="submit">Ver</button>
            </form>
        @endif
    </header>

    @php($any = collect($groups)->flatten()->isNotEmpty())
    @if (! $any)
        <section class="panel empty"><p class="muted">Nenhum lembrete pendente. Crie lembretes na ficha dos órgãos da sua carteira.</p></section>
    @endif
    @foreach ($groups as $title => $items)
        @continue($items->isEmpty())
        <section @class(['panel', 'late-panel' => $title === 'Atrasados'])>
            <h2>{{ $title }} <span class="count">{{ $items->count() }}</span></h2>
            @foreach ($items as $r)
                <div @class(['reminder', 'late' => $r->isOverdue()])>
                    <form method="POST" action="{{ route('crm.reminders.toggle', $r) }}">@csrf @method('PATCH')
                        <button class="iconbtn" type="submit" aria-label="Concluir: {{ $r->title }}" title="Concluir"><x-icon name="check" width="16" height="16" /></button>
                    </form>
                    <div>
                        <b>{{ $r->title }}</b>
                        <span class="small">{{ $r->due_at->format('d/m/Y H:i') }} · <a href="{{ route('agencies.show', $r->agency_id) }}">{{ $r->agency->name }}</a> ({{ $r->agency->uf }})</span>
                    </div>
                </div>
            @endforeach
        </section>
    @endforeach

    @if ($done->isNotEmpty())
        <section class="panel">
            <h2>Concluídos nos últimos 7 dias</h2>
            @foreach ($done as $r)
                <div class="reminder done">
                    <form method="POST" action="{{ route('crm.reminders.toggle', $r) }}">@csrf @method('PATCH')
                        <button class="iconbtn on" type="submit" aria-label="Reabrir: {{ $r->title }}" title="Reabrir"><x-icon name="check" width="16" height="16" /></button>
                    </form>
                    <div><b>{{ $r->title }}</b><span class="small">concluído em {{ $r->done_at->format('d/m/Y H:i') }} · <a href="{{ route('agencies.show', $r->agency_id) }}">{{ $r->agency->name }}</a></span></div>
                </div>
            @endforeach
        </section>
    @endif
</x-layouts.app>
