<?php

namespace App\Console\Commands;

use App\Models\Municipality;
use App\Pntp\LeadScorer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Atualiza a população estimada de cada município (IBGE, tabela 6579) e recalcula a pontuação. */
class ImportPopulation extends Command
{
    public const URL = 'https://servicodados.ibge.gov.br/api/v3/agregados/6579/periodos/-1/variaveis/9324?localidades=N6[all]';

    protected $signature = 'ibge:populacao {--arquivo= : JSON já baixado da API do IBGE, em vez de buscar na internet}';

    protected $description = 'Atualiza a população dos municípios com a estimativa mais recente do IBGE';

    public function handle(LeadScorer $scorer): int
    {
        try {
            $json = $this->option('arquivo')
                ? json_decode((string) file_get_contents($this->option('arquivo')), true)
                : Http::timeout(120)->retry(2, 2000)->get(self::URL)->throw()->json();
        } catch (Throwable $e) {
            $this->error('Não foi possível buscar os dados do IBGE: '.$e->getMessage());

            return self::FAILURE;
        }

        $series = $json[0]['resultados'][0]['series'] ?? null;
        if (! is_array($series)) {
            $this->error('A resposta do IBGE veio num formato inesperado.');

            return self::FAILURE;
        }

        $updated = 0;
        foreach ($series as $item) {
            $ibge = (int) ($item['localidade']['id'] ?? 0);
            $serie = $item['serie'] ?? [];
            $year = (int) array_key_last($serie);
            $population = $serie[$year] ?? null;
            if ($ibge && is_numeric($population)) {
                $updated += Municipality::whereKey($ibge)->update(['population' => (int) $population, 'population_year' => $year]);
            }
        }
        $scored = $scorer->scoreAll();
        $this->info("População atualizada em {$updated} municípios. Pontuação recalculada para {$scored} órgãos.");

        return self::SUCCESS;
    }
}
