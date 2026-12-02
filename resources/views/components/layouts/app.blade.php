@props(['title'])
@php
    $nav = [
        ['dashboard', 'Painel', 'layout-dashboard', null],
        ['agencies.*', 'Órgãos', 'building-2', null],
        ['pipeline.*', 'Funil', 'kanban', null],
        ['agenda', 'Agenda', 'calendar', null],
        ['portfolio', 'Carteiras', 'briefcase', 'manage-data'],
        ['score.edit', 'Pontuação', 'filter', 'manage-data'],
        ['imports.index', 'Importações PNTP', 'upload', 'manage-data'],
        ['users.index', 'Usuários', 'users', 'admin'],
    ];
    $dueCount = \App\Models\Reminder::pending()->where('user_id', auth()->id())->where('due_at', '<=', now()->endOfDay())->count();
@endphp
<x-layouts.base :title="$title">
    <a class="skip" href="#conteudo">Pular para o conteúdo</a>
    <div class="shell">
        <aside class="side" aria-label="Menu principal">
            <div class="brand">
                <x-nexmind-logo :height="26" :on-dark="true" />
                <span>Prospec</span>
            </div>
            <nav>
                @foreach ($nav as [$route, $label, $icon, $ability])
                    @if (! $ability || auth()->user()->can($ability))
                        <a href="{{ route(str_replace('.*', '.index', $route)) }}" @class(['on' => request()->routeIs($route)]) @if (request()->routeIs($route)) aria-current="page" @endif>
                            <x-icon :name="$icon" width="16" height="16" />{{ $label }}@if ($route === 'agenda' && $dueCount)<span class="badge" aria-label="{{ $dueCount }} lembretes para hoje ou atrasados">{{ $dueCount }}</span>@endif
                        </a>
                    @endif
                @endforeach
            </nav>
            <div class="me">
                <a href="{{ route('account') }}" @class(['on' => request()->routeIs('account')])><b>{{ auth()->user()->name }}</b><span>{{ auth()->user()->roleLabel() }}</span></a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="linkbtn"><x-icon name="log-out" width="16" height="16" />Sair</button>
                </form>
            </div>
        </aside>
        <main id="conteudo" class="main">
            @if (session('status'))
                <div class="flash" role="status">{{ session('status') }}</div>
            @endif
            {{ $slot }}
            <x-nexmind-credit class="foot" />
        </main>
    </div>
</x-layouts.base>
