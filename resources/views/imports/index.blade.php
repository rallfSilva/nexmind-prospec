<x-layouts.app title="Importações PNTP">
    <header class="head">
        <h1>Importações do PNTP</h1>
        <p class="muted">Quando a Atricon publicar um ciclo novo, baixe o ZIP em <a href="https://pntp.atricon.org.br/dados-abertos/" target="_blank" rel="noopener">pntp.atricon.org.br/dados-abertos</a>, abra-o e envie aqui a planilha <code>avaliacoes_pntp_&lt;ano&gt;.xlsx</code>. Reimportar um ciclo substitui as notas dele sem apagar órgãos.</p>
    </header>

    <section class="panel narrow">
        <h2>Enviar planilha</h2>
        @error('file')<div class="alert" role="alert">{{ $message }}</div>@enderror
        <form method="POST" action="{{ route('imports.store') }}" enctype="multipart/form-data" class="stack">
            @csrf
            <div class="field">
                <label for="file">Planilha .xlsx (até 20 MB)</label>
                <input class="inp" id="file" name="file" type="file" accept=".xlsx" required>
            </div>
            <div class="field">
                <label for="cycle">Ciclo (opcional, se o ano não estiver no nome do arquivo)</label>
                <input class="inp" id="cycle" name="cycle" type="number" min="2022" max="2100" value="{{ old('cycle') }}" placeholder="Ex.: 2026">
                @error('cycle')<span class="err">{{ $message }}</span>@enderror
            </div>
            <button class="btn btn-primary" type="submit">Importar</button>
            <p class="note">A importação leva cerca de 15 segundos por ciclo. Não feche a página.</p>
        </form>
    </section>

    <section class="panel">
        <h2>Histórico</h2>
        @if ($runs->isEmpty())
            <p class="muted">Nenhuma importação ainda.</p>
        @else
            <div class="tbl">
                <table>
                    <thead><tr><th scope="col">Data</th><th scope="col">Ciclo</th><th scope="col">Arquivo</th><th scope="col" class="r">Órgãos</th><th scope="col" class="r">Novos</th><th scope="col">Por nível</th><th scope="col">Quem</th></tr></thead>
                    <tbody>
                        @foreach ($runs as $run)
                            <tr>
                                <td>{{ $run->created_at->format('d/m/Y H:i') }}</td>
                                <td><b>{{ $run->cycle }}</b></td>
                                <td>{{ $run->file_name }}</td>
                                <td class="r num">{{ number_format($run->evaluations_saved, 0, ',', '.') }}</td>
                                <td class="r num">{{ number_format($run->agencies_created, 0, ',', '.') }}</td>
                                <td class="small">@foreach ($run->level_counts ?? [] as $level => $n){{ $level }}: {{ number_format($n, 0, ',', '.') }}@if (! $loop->last) · @endif @endforeach</td>
                                <td>{{ $run->user?->name ?? 'Linha de comando' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.app>
