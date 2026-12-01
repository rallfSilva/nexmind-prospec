<?php

namespace App\Console\Commands;

use App\Pntp\Importer;
use Illuminate\Console\Command;
use Throwable;

class ImportPntp extends Command
{
    protected $signature = 'pntp:importar {arquivo* : Planilha avaliacoes_pntp_<ano>.xlsx ou o ZIP dos dados abertos} {--ciclo= : Ano do ciclo, se não estiver no nome do arquivo}';

    protected $description = 'Importa um ou mais ciclos do PNTP a partir dos dados abertos da Atricon';

    public function handle(Importer $importer): int
    {
        $files = $this->argument('arquivo');
        // Do ciclo mais antigo para o mais novo, para o nome e o site mais recentes prevalecerem.
        usort($files, fn ($a, $b) => (Importer::cycleFromName($a) ?? 0) <=> (Importer::cycleFromName($b) ?? 0));

        foreach ($files as $file) {
            $this->info("Importando {$file}...");
            try {
                $run = $importer->import($file, $this->option('ciclo') ? (int) $this->option('ciclo') : null);
            } catch (Throwable $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }
            $this->line("Ciclo {$run->cycle}: {$run->rows_read} linhas lidas, {$run->evaluations_saved} notas gravadas, {$run->agencies_created} órgãos novos ({$run->message}).");
            $this->table(['Nível', 'Órgãos'], collect($run->level_counts)->map(fn ($n, $level) => [$level, $n])->values()->all());
        }

        return self::SUCCESS;
    }
}
