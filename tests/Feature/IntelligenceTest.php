<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Evaluation;
use App\Models\Municipality;
use App\Models\User;
use App\Pntp\LeadScorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class IntelligenceTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<int, array{0:string, 1:?float}> $history ciclo => [nível, nota] */
    private function agency(string $name, string $kind, ?int $ibge, array $history, ?int $code = null): Agency
    {
        static $next = 1000;
        ksort($history);
        $cycles = array_keys($history);
        $last = end($cycles);
        $prev = count($cycles) > 1 ? $history[$cycles[count($cycles) - 2]][0] : null;

        $agency = Agency::create([
            'pntp_entity_id' => $code ?? $next++,
            'name' => $name, 'uf' => 'PI', 'kind' => $kind, 'power' => $kind === 'camara' ? 'Legislativo' : 'Executivo', 'sphere' => 'Municipal',
            'municipality_ibge' => $ibge, 'latest_cycle' => $last, 'latest_level' => $history[$last][0],
            'latest_index' => $history[$last][1], 'previous_level' => $prev,
        ]);
        foreach ($history as $cycle => [$level, $index]) {
            Evaluation::create(['agency_id' => $agency->id, 'cycle' => $cycle, 'level' => $level, 'level_raw' => $level, 'transparency_index' => $index, 'evaluated' => $index !== null]);
        }

        return $agency;
    }

    private function scenario(): void
    {
        Municipality::create(['ibge' => 2211001, 'name' => 'Teresina', 'name_key' => 'teresina', 'uf' => 'PI', 'population' => 900000]);
        Municipality::create(['ibge' => 2200053, 'name' => 'Acauã', 'name_key' => 'acaua', 'uf' => 'PI', 'population' => 7000]);
        Municipality::create(['ibge' => 2207702, 'name' => 'Parnaíba', 'name_key' => 'parnaiba', 'uf' => 'PI', 'population' => 60000]);

        // Teresina: prefeitura perdeu o selo; câmara crítica. As duas sem selo → par.
        $this->agency('Prefeitura Municipal de Teresina', 'prefeitura', 2211001, [2025 => ['Ouro', 90.0], 2026 => ['Elevado', 80.0]]);
        $this->agency('Câmara Municipal de Teresina', 'camara', 2211001, [2025 => ['Básico', 40.0], 2026 => ['Inicial', 20.0]]);
        // Acauã: prefeitura caiu de Intermediário para Básico; câmara tem Prata (sem par).
        $this->agency('Prefeitura Municipal de Acauã', 'prefeitura', 2200053, [2025 => ['Intermediário', 60.0], 2026 => ['Básico', 35.0]]);
        $this->agency('Câmara Municipal de Acauã', 'camara', 2200053, [2025 => ['Prata', 80.0], 2026 => ['Prata', 82.0]]);
        // Parnaíba: prefeitura sem nota em 2026.
        $this->agency('Prefeitura Municipal de Parnaíba', 'prefeitura', 2207702, [2025 => ['Intermediário', 55.0], 2026 => ['Não avaliado', null]]);
        // Órgão só de 2022, sem código da entidade: não é lead.
        Agency::create(['name' => 'Antigo Órgão', 'uf' => 'PI', 'kind' => 'outro', 'power' => 'Executivo', 'sphere' => 'Municipal', 'latest_cycle' => 2022, 'latest_level' => 'Básico']);

        app(LeadScorer::class)->scoreAll();
    }

    private function score(string $name): Agency
    {
        return Agency::where('name', $name)->sole();
    }

    public function test_pontuacao_aplica_cada_regra(): void
    {
        $this->scenario();

        $pref = $this->score('Prefeitura Municipal de Teresina');
        $this->assertEquals(['perdeu_selo' => 30, 'elevado' => 25, 'par_municipio' => 15, 'populacao' => 15], $pref->score_reasons);
        $this->assertSame(85, $pref->lead_score);

        $camara = $this->score('Câmara Municipal de Teresina');
        $this->assertEquals(['critico' => 20, 'caiu_nivel' => 10, 'par_municipio' => 15, 'populacao' => 15], $camara->score_reasons);
        $this->assertSame(60, $camara->lead_score);

        $acaua = $this->score('Prefeitura Municipal de Acauã');
        $this->assertEquals(['basico' => 12, 'caiu_nivel' => 10, 'populacao' => 2], $acaua->score_reasons, 'Câmara com Prata não forma par; 10% de 15 arredonda para 2.');

        $this->assertEquals(['sem_nota' => 15, 'populacao' => 11], $this->score('Prefeitura Municipal de Parnaíba')->score_reasons);
        $this->assertNull($this->score('Câmara Municipal de Acauã')->lead_score, 'Órgão com selo não é lead.');
        $this->assertNull($this->score('Antigo Órgão')->lead_score, 'Órgão sem código da entidade não é lead.');
    }

    public function test_fator_de_populacao(): void
    {
        $this->assertSame(0.0, LeadScorer::populationFactor(null));
        $this->assertSame(0.1, LeadScorer::populationFactor(9999));
        $this->assertSame(0.25, LeadScorer::populationFactor(10000));
        $this->assertSame(0.45, LeadScorer::populationFactor(20000));
        $this->assertSame(0.75, LeadScorer::populationFactor(50000));
        $this->assertSame(1.0, LeadScorer::populationFactor(100000));
    }

    public function test_lista_filtra_e_ordena(): void
    {
        $this->scenario();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('agencies.index'))->assertOk()
            ->assertSeeInOrder(['Prefeitura Municipal de Teresina', 'Câmara Municipal de Teresina', 'Prefeitura Municipal de Parnaíba', 'Prefeitura Municipal de Acauã'])
            ->assertDontSee('Câmara Municipal de Acauã');

        $this->actingAs($user)->get(route('agencies.index', ['situacao' => 'perdeu']))
            ->assertSee('Prefeitura Municipal de Teresina')->assertDontSee('Câmara Municipal de Teresina');
        $this->actingAs($user)->get(route('agencies.index', ['situacao' => 'sem_nota']))
            ->assertSee('Prefeitura Municipal de Parnaíba')->assertDontSee('Prefeitura Municipal de Acauã');
        $this->actingAs($user)->get(route('agencies.index', ['tipo' => 'camara']))
            ->assertSee('Câmara Municipal de Teresina')->assertDontSee('Prefeitura Municipal de Teresina');
        $this->actingAs($user)->get(route('agencies.index', ['nivel' => ['Básico']]))
            ->assertSee('Prefeitura Municipal de Acauã')->assertDontSee('Prefeitura Municipal de Parnaíba');
        $this->actingAs($user)->get(route('agencies.index', ['pontuacao_min' => 61]))
            ->assertSee('Prefeitura Municipal de Teresina')->assertDontSee('Câmara Municipal de Teresina');
        $this->actingAs($user)->get(route('agencies.index', ['q' => 'acauã']))
            ->assertSee('Prefeitura Municipal de Acauã')->assertDontSee('Municipal de Teresina');
        $this->actingAs($user)->get(route('agencies.index', ['situacao' => 'todos', 'uf' => 'PI', 'ordem' => 'nome']))
            ->assertSeeInOrder(['Câmara Municipal de Acauã', 'Câmara Municipal de Teresina', 'Prefeitura Municipal de Acauã'])
            ->assertDontSee('Antigo Órgão');
        $this->actingAs($user)->get(route('agencies.index', ['uf' => 'XX', 'ordem' => 'invalida', 'q' => '%']))->assertOk();
    }

    public function test_exporta_excel_com_os_filtros(): void
    {
        $this->scenario();

        $response = $this->actingAs(User::factory()->create())->get(route('agencies.export', ['tipo' => 'prefeitura']));
        $response->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = tempnam(sys_get_temp_dir(), 'exp').'.xlsx';
        file_put_contents($path, $response->streamedContent());
        $reader = new Reader;
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }
        $reader->close();
        unlink($path);

        $this->assertSame('UF', $rows[0][0]);
        $this->assertCount(4, $rows, 'Cabeçalho + três prefeituras sem selo.');
        $this->assertSame(['PI', 'Teresina', 'Prefeitura Municipal de Teresina', 'Prefeitura', 'Elevado'], array_slice($rows[1], 0, 5));
        $this->assertSame(85, (int) $rows[1][8]);
        $this->assertStringContainsString('Perdeu o selo (+30)', $rows[1][9]);
    }

    public function test_ficha_do_orgao(): void
    {
        $this->scenario();
        $pref = $this->score('Prefeitura Municipal de Teresina');

        $this->actingAs(User::factory()->create())->get(route('agencies.show', $pref))->assertOk()
            ->assertSee('Prefeitura Municipal de Teresina')
            ->assertSee('Perdeu o selo')
            ->assertSee('Câmara Municipal de Teresina')
            ->assertSeeInOrder(['2025', 'Ouro', '2026', 'Elevado']);
        $this->actingAs(User::factory()->create())->get(route('agencies.show', 999999))->assertNotFound();
    }

    public function test_pesos_da_pontuacao(): void
    {
        $this->scenario();
        $vendedor = User::factory()->create(['role' => 'vendedor']);
        $gestor = User::factory()->create(['role' => 'gestor']);

        $this->actingAs($vendedor)->get(route('score.edit'))->assertForbidden();
        $this->actingAs($vendedor)->put(route('score.update'), [])->assertForbidden();
        $this->actingAs($gestor)->get(route('score.edit'))->assertOk()->assertSee('Perdeu o selo');

        $pesos = LeadScorer::weights();
        $pesos['perdeu_selo'] = 50;
        $this->actingAs($gestor)->put(route('score.update'), ['pesos' => $pesos])->assertSessionHas('status');
        $this->assertSame(100, $this->score('Prefeitura Municipal de Teresina')->lead_score, 'A soma para em 100.');

        $pesos['elevado'] = 150;
        $this->actingAs($gestor)->put(route('score.update'), ['pesos' => $pesos])->assertSessionHasErrors('pesos.elevado');

        $this->actingAs($gestor)->post(route('score.reset'))->assertSessionHas('status', 'Pesos voltaram ao padrão.');
        $this->assertSame(85, $this->score('Prefeitura Municipal de Teresina')->lead_score);
    }

    public function test_populacao_do_ibge_recalcula_a_pontuacao(): void
    {
        $this->scenario();
        $json = [['resultados' => [['series' => [
            ['localidade' => ['id' => '2200053'], 'serie' => ['2026' => '150000']],
            ['localidade' => ['id' => '9999999'], 'serie' => ['2026' => '10']],
        ]]]]];
        $path = tempnam(sys_get_temp_dir(), 'ibge');
        file_put_contents($path, json_encode($json));

        $this->artisan('ibge:populacao', ['--arquivo' => $path])
            ->expectsOutputToContain('População atualizada em 1 municípios')->assertSuccessful();
        unlink($path);

        $this->assertSame(150000, Municipality::find(2200053)->population);
        $this->assertSame(2026, Municipality::find(2200053)->population_year);
        $this->assertSame(37, $this->score('Prefeitura Municipal de Acauã')->lead_score);
    }

    public function test_painel_mostra_o_mapa_por_estado(): void
    {
        $this->scenario();

        $this->actingAs(User::factory()->create())->get('/')->assertOk()
            ->assertSee(route('agencies.index', ['uf' => 'PI']), false);
    }
}
