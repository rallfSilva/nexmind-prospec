@php($opp = $agency->opportunity)
@php($isManager = auth()->user()->canManageData())
@if ($errors->any())<div class="alert" role="alert">{{ $errors->first() }}</div>@endif

<section class="panel crm" id="crm" aria-labelledby="crm-h">
    <div class="row-between">
        <div>
            <h2 id="crm-h">Prospecção</h2>
            @if ($opp)
                <p class="muted">
                    <span class="stage st-{{ $opp->stage }}">{{ $opp->stageLabel() }}</span>
                    desde {{ $opp->stage_changed_at?->format('d/m/Y') }} ·
                    Responsável: <b>{{ $opp->owner?->name ?? 'ninguém' }}</b>
                    @if ($opp->value) · Valor estimado: <b>R$ {{ number_format($opp->value, 2, ',', '.') }}</b>@endif
                    @if ($opp->stage === 'perdido' && $opp->lost_reason) · Motivo: {{ $opp->lost_reason }}@endif
                </p>
            @else
                <p class="muted">Ninguém está trabalhando este órgão ainda.</p>
            @endif
        </div>
        @if ($canWork && (! $opp || (! $opp->user_id && ! $isManager)))
            <form method="POST" action="{{ route('crm.start', $agency) }}">@csrf
                <button class="btn btn-primary" type="submit"><x-icon name="plus" width="16" height="16" />Adicionar à minha carteira</button>
            </form>
        @endif
    </div>

    @if (! $canWork)
        <p class="note">Este órgão está na carteira de {{ $opp?->owner?->name }}. Você pode consultar, mas só o responsável ou o gestor registram ações.</p>
    @endif

    @if ($canWork && ($opp || $isManager))
        <div class="crm-forms">
            @if ($opp)
                <form method="POST" action="{{ route('crm.update', $agency) }}" class="inline-form">
                    @csrf @method('PUT')
                    <div class="field">
                        <label for="stage">Etapa</label>
                        <select class="inp" id="stage" name="stage">
                            @foreach (\App\Crm\Stage::LABELS as $key => $label)
                                <option value="{{ $key }}" @selected(old('stage', $opp->stage) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="value">Valor estimado (R$)</label>
                        <input class="inp" id="value" name="value" type="number" step="0.01" min="0" value="{{ old('value', $opp->value) }}" placeholder="0,00">
                    </div>
                    <div class="field grow">
                        <label for="lost_reason">Motivo da perda (se perdido)</label>
                        <input class="inp" id="lost_reason" name="lost_reason" maxlength="200" value="{{ old('lost_reason', $opp->lost_reason) }}" placeholder="Ex.: já contratou outro fornecedor">
                    </div>
                    <button class="btn" type="submit">Salvar</button>
                </form>
            @endif
            @if ($isManager)
                <form method="POST" action="{{ route('crm.start', $agency) }}" class="inline-form">
                    @csrf
                    <div class="field">
                        <label for="owner">{{ $opp ? 'Repassar para' : 'Abrir oportunidade para' }}</label>
                        <select class="inp" id="owner" name="user_id">
                            <option value="">Sem responsável</option>
                            @foreach ($sellers as $s)
                                <option value="{{ $s->id }}" @selected($opp?->user_id === $s->id || (! $opp && $s->id === auth()->id()))>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn" type="submit">{{ $opp ? 'Repassar' : 'Abrir' }}</button>
                </form>
            @endif
        </div>
    @endif
</section>

<div class="grid2">
    <section class="panel" id="contatos" aria-labelledby="contatos-h">
        <h2 id="contatos-h">Contatos</h2>
        @forelse ($agency->contacts as $c)
            <div class="contact">
                <div>
                    <b>{{ $c->name }}</b>@if ($c->role)<span class="small"> · {{ $c->role }}</span>@endif
                    <div class="links">
                        @if ($c->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $c->phone) }}"><x-icon name="phone" width="14" height="14" />{{ $c->phone }}</a>@endif
                        @if ($c->whatsappUrl())<a href="{{ $c->whatsappUrl() }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>@endif
                        @if ($c->email)<a href="mailto:{{ $c->email }}"><x-icon name="mail" width="14" height="14" />{{ $c->email }}</a>@endif
                    </div>
                    @if ($c->notes)<p class="small">{{ $c->notes }}</p>@endif
                </div>
                @if ($canWork)
                    <form method="POST" action="{{ route('crm.contacts.destroy', $c) }}">@csrf @method('DELETE')
                        <button class="iconbtn" type="submit" aria-label="Remover {{ $c->name }}" title="Remover"><x-icon name="trash" width="16" height="16" /></button>
                    </form>
                @endif
            </div>
        @empty
            <p class="muted">Nenhum contato cadastrado.</p>
        @endforelse
        @if ($canWork)
            <details class="add" @if ($errors->hasAny(['name', 'email', 'phone'])) open @endif>
                <summary>Novo contato</summary>
                <form method="POST" action="{{ route('crm.contacts.store', $agency) }}" class="stack">
                    @csrf
                    <div class="field"><label for="c-name">Nome</label><input class="inp" id="c-name" name="name" required maxlength="120" value="{{ old('name') }}"></div>
                    <div class="field"><label for="c-role">Cargo</label><input class="inp" id="c-role" name="role" maxlength="120" value="{{ old('role') }}" placeholder="Ex.: Controlador interno"></div>
                    <div class="pair">
                        <div class="field"><label for="c-phone">Telefone</label><input class="inp" id="c-phone" name="phone" maxlength="40" value="{{ old('phone') }}" placeholder="(86) 99999-0000"></div>
                        <div class="field"><label for="c-email">E-mail</label><input class="inp" id="c-email" name="email" type="email" maxlength="160" value="{{ old('email') }}"></div>
                    </div>
                    <div class="field"><label for="c-notes">Observação</label><input class="inp" id="c-notes" name="notes" maxlength="500" value="{{ old('notes') }}"></div>
                    <button class="btn" type="submit">Salvar contato</button>
                </form>
            </details>
        @endif
    </section>

    <section class="panel" id="lembretes" aria-labelledby="lembretes-h">
        <h2 id="lembretes-h">Lembretes</h2>
        @php($pending = $agency->reminders->whereNull('done_at'))
        @forelse ($pending as $r)
            <div @class(['reminder', 'late' => $r->isOverdue()])>
                <form method="POST" action="{{ route('crm.reminders.toggle', $r) }}">@csrf @method('PATCH')
                    <button class="iconbtn" type="submit" aria-label="Concluir: {{ $r->title }}" title="Concluir" @disabled(! ($r->user_id === auth()->id() || $isManager))><x-icon name="check" width="16" height="16" /></button>
                </form>
                <div><b>{{ $r->title }}</b><span class="small">{{ $r->due_at->format('d/m/Y H:i') }} · {{ $r->user->name }}@if ($r->isOverdue()) · atrasado @endif</span></div>
            </div>
        @empty
            <p class="muted">Nenhum lembrete pendente.</p>
        @endforelse
        @if ($canWork)
            <details class="add" @if ($errors->hasAny(['title', 'due_at'])) open @endif>
                <summary>Novo lembrete</summary>
                <form method="POST" action="{{ route('crm.reminders.store', $agency) }}" class="stack">
                    @csrf
                    <div class="field"><label for="r-title">O que fazer</label><input class="inp" id="r-title" name="title" required maxlength="200" value="{{ old('title') }}" placeholder="Ex.: Ligar para o controlador"></div>
                    <div class="pair">
                        <div class="field"><label for="r-due">Quando</label><input class="inp" id="r-due" name="due_at" type="datetime-local" required value="{{ old('due_at', now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i')) }}"></div>
                        @if ($isManager)
                            <div class="field"><label for="r-user">Para</label>
                                <select class="inp" id="r-user" name="user_id">
                                    @foreach ($sellers as $s)<option value="{{ $s->id }}" @selected(($opp?->user_id ?? auth()->id()) === $s->id)>{{ $s->name }}</option>@endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                    <button class="btn" type="submit">Criar lembrete</button>
                </form>
            </details>
        @endif
    </section>
</div>

<section class="panel" id="historico" aria-labelledby="historico-h">
    <h2 id="historico-h">Histórico comercial</h2>
    @if ($canWork)
        <form method="POST" action="{{ route('crm.activities.store', $agency) }}" class="activity-form">
            @csrf
            <div class="field">
                <label for="a-type">Tipo</label>
                <select class="inp" id="a-type" name="type">
                    @foreach (\App\Crm\ActivityType::LABELS as $key => $label)<option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="a-when">Quando</label>
                <input class="inp" id="a-when" name="happened_at" type="datetime-local" value="{{ old('happened_at', now()->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}">
            </div>
            <div class="field grow">
                <label for="a-body">O que aconteceu</label>
                <textarea class="inp" id="a-body" name="body" rows="2" required maxlength="5000" placeholder="Ex.: Falei com o controlador, pediu proposta até sexta.">{{ old('body') }}</textarea>
            </div>
            <button class="btn" type="submit">Registrar</button>
        </form>
    @endif
    @if ($activities->isEmpty())
        <p class="muted">Nada registrado ainda.</p>
    @else
        <ol class="timeline">
            @foreach ($activities as $a)
                <li @class(['sys' => array_key_exists($a->type, \App\Crm\ActivityType::SYSTEM)])>
                    <span class="small">{{ $a->happened_at->format('d/m/Y H:i') }} · {{ $a->typeLabel() }} · {{ $a->user?->name ?? 'usuário removido' }}</span>
                    <p>{!! nl2br(e($a->body)) !!}</p>
                </li>
            @endforeach
        </ol>
    @endif
</section>
