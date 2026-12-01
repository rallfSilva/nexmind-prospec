<x-layouts.base title="Entrar">
    <main class="login">
        <div class="form">
            <x-nexmind-logo :height="34" />
            <div>
                <h1>Prospecção de órgãos públicos</h1>
                <p class="muted">Acesso restrito à equipe NexMind.</p>
            </div>
            @error('email')
                <div class="alert" role="alert">{{ $message }}</div>
            @enderror
            <form method="POST" action="{{ route('login.store') }}" class="stack" novalidate>
                @csrf
                <div class="field">
                    <label for="email">E-mail</label>
                    <input class="inp" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Senha</label>
                    <div class="inp-group">
                        <input class="inp" id="password" name="password" type="password" autocomplete="current-password" required>
                        <button type="button" class="linkbtn" data-toggle-password aria-controls="password" aria-pressed="false">Mostrar</button>
                    </div>
                    @error('password')<span class="err">{{ $message }}</span>@enderror
                </div>
                <label class="check"><input type="checkbox" name="remember" value="1"> Lembrar acesso neste computador</label>
                <button class="btn btn-primary" type="submit">Entrar</button>
            </form>
            <x-nexmind-credit />
        </div>
        <div class="art" aria-hidden="true">
            <p>Os dados oficiais do PNTP mostram quais prefeituras, câmaras e autarquias ainda não chegaram ao selo de transparência.</p>
        </div>
    </main>
</x-layouts.base>
