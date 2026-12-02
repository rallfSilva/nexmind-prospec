<x-layouts.app title="Usuários">
    <header class="head">
        <h1>Usuários</h1>
        <p class="muted">Administrador gerencia tudo. Gestor comercial importa dados e vê todo o território. Vendedor trabalha nos órgãos da carteira dele e nos que estão livres.</p>
    </header>
    @if ($errors->any())<div class="alert" role="alert">{{ $errors->first() }}</div>@endif

    <section class="panel">
        <div class="tbl">
            <table>
                <thead><tr><th scope="col">Nome</th><th scope="col">E-mail</th><th scope="col">Último acesso</th><th scope="col">Perfil, situação e senha</th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr @class(['off' => ! $user->active])>
                            <td><b>{{ $user->name }}</b></td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->last_login_at?->format('d/m/Y H:i') ?? 'Nunca' }}</td>
                            <td>
                                <form method="POST" action="{{ route('users.update', $user) }}" class="inline">
                                    @csrf @method('PUT')
                                    <label class="sr" for="role-{{ $user->id }}">Perfil de {{ $user->name }}</label>
                                    <select class="inp" id="role-{{ $user->id }}" name="role">
                                        @foreach (\App\Models\User::ROLES as $value => $label)
                                            <option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <label class="check"><input type="checkbox" name="active" value="1" @checked($user->active)> Ativo</label>
                                    <label class="sr" for="pw-{{ $user->id }}">Nova senha para {{ $user->name }}</label>
                                    <input class="inp" id="pw-{{ $user->id }}" name="password" type="password" placeholder="Nova senha (opcional)" autocomplete="new-password">
                                    <button class="btn" type="submit">Salvar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel narrow">
        <h2>Novo usuário</h2>
        <form method="POST" action="{{ route('users.store') }}" class="stack">
            @csrf
            <div class="field"><label for="name">Nome</label><input class="inp" id="name" name="name" value="{{ old('name') }}" required></div>
            <div class="field"><label for="email">E-mail</label><input class="inp" id="email" name="email" type="email" value="{{ old('email') }}" required></div>
            <div class="field">
                <label for="role">Perfil</label>
                <select class="inp" id="role" name="role">
                    @foreach (\App\Models\User::ROLES as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', 'vendedor') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label for="password">Senha inicial (mínimo 10 caracteres)</label><input class="inp" id="password" name="password" type="password" autocomplete="new-password" required></div>
            <button class="btn btn-primary" type="submit">Criar usuário</button>
        </form>
    </section>
</x-layouts.app>
