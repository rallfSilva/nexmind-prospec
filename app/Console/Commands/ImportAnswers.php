<?php

namespace App\Console\Commands;

use App\Pntp\AnswersImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportAnswers extends Command
{
    protected $signature = 'pntp:respostas {arquivo* : ZIP dos dados abertos ou planilhas respostas_<UF>_<ano>.xlsx}';

    protected $description = 'Importa as respostas por critério do PNTP, usadas no diagnóstico em PDF';

    public function handle(AnswersImporter $importer): int
    {
        foreach ($this->argument('arquivo') as $file) {
            $this->info("Lendo {$file}...");
            try {
                $t = $importer->import($file, fn (string $name) => $this->line("  {$name}"));
            } catch (Throwable $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }
            $this->info("{$t['files']} planilhas, {$t['rows']} respostas lidas, {$t['agencies']} órgãos atualizados, {$t['failed']} itens não atendidos guardados.");
            if ($t['unknown']) {
                $this->warn("{$t['unknown']} entidades das respostas não estão cadastradas. Importe antes a planilha de avaliações do mesmo ciclo (pntp:importar).");
            }
        }

        return self::SUCCESS;
    }
}
