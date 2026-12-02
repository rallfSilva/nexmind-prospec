<x-layouts.app title="Minha conta">
    <header class="head">
        <h1>Minha conta</h1>
        <p class="muted">{{ auth()->user()->name }} · {{ auth()->user()->email }} · {{ auth()->user()->roleLabel() }}</p>
    </header>
    <section class="panel narrow">
        <h2>Trocar senha</h2>
        <form method="POST" action="{{ route('account.password') }}" class="stack">
            @csrf @method('PUT')
            <div class="field">
                <label for="current_password">Senha atual</label>
                <input class="inp" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                @error('current_password')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password">Nova senha (mínimo 10 caracteres)</label>
                <input class="inp" id="password" name="password" type="password" autocomplete="new-password" required>
                @error('password')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Repita a nova senha</label>
                <input class="inp" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary" type="submit">Salvar nova senha</button>
        </form>
    </section>
</x-layouts.app>
