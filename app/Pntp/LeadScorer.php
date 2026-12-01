<?php

namespace App\Pntp;

use App\Models\Agency;
use App\Models\Evaluation;
use App\Models\Setting;

/**
 * Pontuação do lead, de 0 a 100: quanto maior, mais vale abordar o órgão agora.
 *
 * Só recebem nota os órgãos sem selo no ciclo mais recente: os que ficaram
 * abaixo da Prata e os que não tiveram nota nesse ciclo. Cada regra soma o seu
 * peso, e a soma para em 100. Os pesos podem ser ajustados na tela Pontuação.
 */
class LeadScorer
{
    /** @var array<string, array{label:string, weight:int, help:string}> */
    public const RULES = [
        'perdeu_selo' => ['label' => 'Perdeu o selo', 'weight' => 30, 'help' => 'Tinha Diamante, Ouro ou Prata no ciclo anterior e caiu para baixo da Prata.'],
        'elevado' => ['label' => 'Está em Elevado', 'weight' => 25, 'help' => 'Nota de 75% ou mais, mas sem selo por faltar critério essencial: perto de conquistar.'],
        'critico' => ['label' => 'Transparência crítica', 'weight' => 20, 'help' => 'Nível Inicial ou Inexistente: risco de apontamento do Tribunal de Contas.'],
        'basico' => ['label' => 'Nível Básico', 'weight' => 12, 'help' => 'Nota entre 30% e 50%.'],
        'caiu_nivel' => ['label' => 'Caiu de nível', 'weight' => 10, 'help' => 'Desceu de nível em relação ao ciclo anterior, sem ter perdido selo.'],
        'sem_nota' => ['label' => 'Sem nota no último ciclo', 'weight' => 15, 'help' => 'Estava no cadastro do PNTP, mas não teve avaliação no ciclo mais recente.'],
        'par_municipio' => ['label' => 'Prefeitura e câmara juntas', 'weight' => 15, 'help' => 'O outro Poder do mesmo município também está sem selo: dá para vender aos dois.'],
        'populacao' => ['label' => 'Tamanho do município', 'weight' => 15, 'help' => 'Peso inteiro a partir de 100 mil habitantes; 75% de 50 a 100 mil; 45% de 20 a 50 mil; 25% de 10 a 20 mil; 10% abaixo disso.'],
    ];

    /** @return array<string, int> */
    public static function weights(): array
    {
        $saved = Setting::get('score_weights', []);
        $weights = [];
        foreach (self::RULES as $key => $rule) {
            $weights[$key] = (int) ($saved[$key] ?? $rule['weight']);
        }

        return $weights;
    }

    /** @param array<string, int> $weights */
    public static function saveWeights(array $weights): void
    {
        Setting::put('score_weights', array_map('intval', array_intersect_key($weights, self::RULES)));
    }

    public static function populationFactor(?int $population): float
    {
        return match (true) {
            $population === null => 0.0,
            $population >= 100000 => 1.0,
            $population >= 50000 => 0.75,
            $population >= 20000 => 0.45,
            $population >= 10000 => 0.25,
            default => 0.10,
        };
    }

    /** Recalcula a pontuação de todos os órgãos. Devolve quantos ficaram com nota. */
    public function scoreAll(): int
    {
        $latestCycle = (int) Evaluation::max('cycle');
        Agency::query()->update(['lead_score' => null, 'score_reasons' => null]);
        if (! $latestCycle) {
            return 0;
        }
        $weights = self::weights();

        $agencies = Agency::query()
            ->leftJoin('municipalities', 'municipalities.ibge', '=', 'agencies.municipality_ibge')
            ->get(['agencies.id', 'agencies.pntp_entity_id', 'agencies.kind', 'agencies.municipality_ibge', 'agencies.latest_cycle', 'agencies.latest_level', 'agencies.previous_level', 'municipalities.population']);

        // Órgãos sem código da entidade só aparecem em 2022 e não são mais avaliados com esse cadastro.
        $isLead = fn ($a) => $a->pntp_entity_id && ! ($a->latest_cycle === $latestCycle && Level::hasSeal($a->latest_level));
        $inLatest = fn ($a) => $a->latest_cycle === $latestCycle && $a->latest_level !== Level::NOT_EVALUATED;

        // Município → tipos (prefeitura/câmara) que também são lead.
        $leadKinds = [];
        foreach ($agencies as $a) {
            if ($a->municipality_ibge && in_array($a->kind, ['prefeitura', 'camara'], true) && $isLead($a)) {
                $leadKinds[$a->municipality_ibge][$a->kind] = true;
            }
        }

        $scored = 0;
        foreach ($agencies as $a) {
            if (! $isLead($a)) {
                continue;
            }
            $reasons = [];
            if ($inLatest($a)) {
                $level = $a->latest_level;
                $lost = Level::hasSeal($a->previous_level);
                if ($lost) {
                    $reasons['perdeu_selo'] = $weights['perdeu_selo'];
                }
                if ($level === 'Elevado') {
                    $reasons['elevado'] = $weights['elevado'];
                }
                if (in_array($level, ['Inicial', 'Inexistente'], true)) {
                    $reasons['critico'] = $weights['critico'];
                }
                if ($level === 'Básico') {
                    $reasons['basico'] = $weights['basico'];
                }
                if (! $lost && Level::compare($a->previous_level, $level) === -1) {
                    $reasons['caiu_nivel'] = $weights['caiu_nivel'];
                }
            } else {
                $reasons['sem_nota'] = $weights['sem_nota'];
            }
            $other = ['prefeitura' => 'camara', 'camara' => 'prefeitura'][$a->kind] ?? null;
            if ($other && $a->municipality_ibge && isset($leadKinds[$a->municipality_ibge][$other])) {
                $reasons['par_municipio'] = $weights['par_municipio'];
            }
            $pop = (int) round($weights['populacao'] * self::populationFactor($a->population !== null ? (int) $a->population : null));
            if ($pop > 0) {
                $reasons['populacao'] = $pop;
            }
            $reasons = array_filter($reasons, fn ($v) => $v > 0);

            Agency::whereKey($a->id)->update([
                'lead_score' => min(100, array_sum($reasons)),
                'score_reasons' => json_encode($reasons),
            ]);
            $scored++;
        }

        return $scored;
    }
}
