<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Evaluation;
use App\Models\User;
use App\Pntp\AnswersImporter;
use App\Pntp\Diagnosis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\PntpSheets;
use Tests\TestCase;
use ZipArchive;

class DiagnosisTest extends TestCase
{
    use PntpSheets, RefreshDatabase;

    private const HEADER = ['ano_exercicio', 'questionario_id', 'entidade_id', 'nome', 'uf', 'poder', 'esfera', 'dimensao_id', 'dimensao_texto', 'criterio_id', 'criterio_texto', 'criterio_item_id', 'item_avaliacao', 'resposta_id', 'resposta_avaliacao', 'resposta_validacao', 'resposta_revisao', 'links_avaliacao', 'links_validacao', 'links_revisao', 'resposta_final', 'links_final', 'created_at'];

    private function agency(int $code, string $name, string $uf = 'RR', ?float $index = 40.0, string $level = 'Básico'): Agency
    {
        $agency = Agency::create([
            'pntp_entity_id' => $code, 'name' => $name, 'uf' => $uf, 'kind' => 'camara', 'power' => 'Legislativo', 'sphere' => 'Municipal',
            'latest_cycle' => 2026, 'latest_level' => $level, 'latest_index' => $index,
        ]);
        Evaluation::create(['agency_id' => $agency->id, 'cycle' => 2026, 'level' => $level, 'level_raw' => $level, 'transparency_index' => $index, 'essentials' => 50.0, 'evaluated' => true]);

        return $agency;
    }

    private function row(int $entity, int $dim, string $dimText, int $crit, string $critText, int $item, string $itemText, mixed $answer): array
    {
        return [2026, 1, $entity, 'Órgão', 'RR', 'Legislativo', 'Municipal', $dim, $dimText, $crit, $critText, $item, $itemText, 1, $answer, $answer, null, null, null, null, $answer, null, '2026-04-20'];
    }

    private function answersSheet(string $name = 'respostas_RR_2026.xlsx', mixed $answer21 = false): string
    {
        return $this->sheet($name, self::HEADER, [
            $this->row(10, 61, 'Informações Prioritárias', 828, '1.1 Possui sítio oficial próprio na internet?', 2416, 'Disponibilidade', true),
            $this->row(10, 62, 'Informações Institucionais', 833, '2.2 Divulga competências e/ou atribuições?', 2421, 'Disponibilidade', $answer21),
            $this->row(10, 64, 'Despesa', 840, '4.1 Divulga o total das despesas empenhadas, liquidadas e pagas?', 2430, 'Disponibilidade', true),
            $this->row(10, 64, 'Despesa', 840, '4.1 Divulga o total das despesas empenhadas, liquidadas e pagas?', 2431, 'Atualidade', false),
            $this->row(10, 64, 'Despesa', 840, '4.1 Divulga o total das despesas empenhadas, liquidadas e pagas?', 2432, 'Série Histórica', null),
            $this->row(11, 61, 'Informações Prioritárias', 828, '1.1 Possui sítio oficial próprio na internet?', 2416, 'Disponibilidade', false),
            $this->row(999, 61, 'Informações Prioritárias', 828, '1.1 Possui sítio oficial próprio na internet?', 2416, 'Disponibilidade', true),
        ]);
    }

    public function test_importa_resumo_por_dimensao_e_itens_nao_atendidos(): void
    {
        $camara = $this->agency(10, 'Câmara Municipal de São Luiz');
        $outra = $this->agency(11, 'Câmara Municipal de Caroebe');

        $totals = app(AnswersImporter::class)->import($this->answersSheet());

        $this->assertSame(['files' => 1, 'rows' => 7, 'agencies' => 2, 'unknown' => 1, 'failed' => 4], $totals);
        $this->assertDatabaseHas('pntp_criteria', ['id' => 840, 'code' => '4.1', 'text' => 'Divulga o total das despesas empenhadas, liquidadas e pagas?', 'dimension_id' => 64]);
        $this->assertDatabaseHas('agency_dimension_results', ['agency_id' => $camara->id, 'dimension_id' => 64, 'items_ok' => 1, 'items_total' => 3]);
        $this->assertDatabaseHas('agency_dimension_results', ['agency_id' => $outra->id, 'dimension_id' => 61, 'items_ok' => 0, 'items_total' => 1]);
        $this->assertSame([2421, 2431, 2432], DB::table('agency_failed_items')->where('agency_id', $camara->id)->orderBy('item_id')->pluck('item_id')->map(fn ($v) => (int) $v)->all());

        // Reimportar substitui as respostas do órgão no ciclo.
        app(AnswersImporter::class)->import($this->answersSheet(answer21: 'Sim'));
        $this->assertSame(2, DB::table('agency_failed_items')->where('agency_id', $camara->id)->count());
        $this->assertDatabaseHas('agency_dimension_results', ['agency_id' => $camara->id, 'dimension_id' => 62, 'items_ok' => 1, 'items_total' => 1]);
    }

    public function test_le_as_planilhas_de_respostas_dentro_do_zip(): void
    {
        $this->agency(10, 'Câmara Municipal de São Luiz');
        $sheet = $this->answersSheet();
        $zipPath = dirname($sheet).'/dados_pntp_2026.zip';
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFile($sheet, 'dados_2026/respostas/respostas_RR_2026.xlsx');
        $zip->addFromString('dados_2026/leia-me.txt', 'x');
        $zip->close();

        $this->artisan('pntp:respostas', ['arquivo' => [$zipPath]])
            ->expectsOutputToContain('1 planilhas, 7 respostas lidas, 1 órgãos atualizados, 3 itens não atendidos guardados.')
            ->expectsOutputToContain('2 entidades das respostas não estão cadastradas')
            ->assertSuccessful();
        $this->artisan('pntp:respostas', ['arquivo' => [$this->sheet('avaliacoes.xlsx', ['a'], [['b']])]])->assertFailed();
    }

    public function test_diagnostico_compara_com_o_estado_e_lista_pendencias(): void
    {
        $camara = $this->agency(10, 'Câmara Municipal de São Luiz', index: 40.0);
        $this->agency(11, 'Câmara Municipal de Caroebe', index: 80.0, level: 'Prata');
        $this->agency(12, 'Câmara Municipal de Natal', uf: 'RN', index: 60.0, level: 'Intermediário');
        app(AnswersImporter::class)->import($this->answersSheet());

        $data = app(Diagnosis::class)->build($camara);
        $this->assertSame(35.0, $data['gap']);
        $this->assertSame(['state_avg' => 60.0, 'state_count' => 2, 'state_rank' => 2, 'state_seals' => 1, 'country_avg' => 60.0, 'country_count' => 3], $data['benchmark']);
        $this->assertSame(2026, $data['answersCycle']);
        $this->assertSame(['Informações Institucionais', 'Despesa', 'Informações Prioritárias'], $data['dimensions']->pluck('name')->all());
        $this->assertSame(['Atualidade', 'Série Histórica'], $data['failed']['Despesa'][0]->items);

        $html = view('diagnosis.pdf', $data + ['consultant' => User::factory()->make(['name' => 'Ana Vendedora', 'email' => 'ana@nexmind.test']), 'generatedAt' => now()])->render();
        $this->assertStringContainsString('faltam 35,0 pontos percentuais', $html);
        $this->assertStringContainsString('2ª posição', $html);
        $this->assertStringContainsString('<b>4.1</b> Divulga o total das despesas', $html);
        $this->assertStringContainsString('(Atualidade, Série Histórica)', $html);
        $this->assertStringContainsString('Ana Vendedora', $html);
        $this->assertStringContainsString('https://nexmind.net.br/', $html);
    }

    public function test_pdf_e_painel_na_ficha(): void
    {
        $camara = $this->agency(10, 'Câmara Municipal de São Luiz');
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('agencies.show', $camara))->assertOk()
            ->assertSee('Ver diagnóstico em PDF')->assertDontSee('Atendimento por dimensão');
        app(AnswersImporter::class)->import($this->answersSheet());
        $this->actingAs($user)->get(route('agencies.show', $camara))->assertSeeInOrder(['Atendimento por dimensão no ciclo 2026', 'Informações Institucionais', '0%']);

        $response = $this->actingAs($user)->get(route('agencies.diagnosis', $camara));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('inline; filename="diagnostico-transparencia-camara-municipal-de-sao-luiz.pdf"', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('attachment', $this->actingAs($user)->get(route('agencies.diagnosis', [$camara, 'baixar' => 1]))->headers->get('content-disposition'));

        $semNota = Agency::create(['pntp_entity_id' => 77, 'name' => 'Consórcio Novo', 'uf' => 'RR', 'kind' => 'consorcio', 'power' => 'Executivo', 'sphere' => 'Municipal', 'latest_cycle' => 2026, 'latest_level' => 'Não avaliado']);
        $this->actingAs($user)->get(route('agencies.diagnosis', $semNota))->assertOk()->assertHeader('content-type', 'application/pdf');
        auth()->logout();
        $this->get(route('agencies.diagnosis', $camara))->assertRedirect(route('login'));
    }
}
