<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Evaluation;
use App\Models\ImportRun;
use App\Models\Municipality;
use App\Pntp\Importer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Support\PntpSheets;
use Tests\TestCase;
use ZipArchive;

class ImportTest extends TestCase
{
    use PntpSheets, RefreshDatabase;

    private function importAll(): void
    {
        $importer = app(Importer::class);
        $importer->import($this->sheet2022());
        $importer->import($this->sheet2025());
        $importer->import($this->sheet2026());
    }

    public function test_formato_2022_padroniza_nivel_e_nao_guarda_dados_pessoais(): void
    {
        $run = app(Importer::class)->import($this->sheet2022());

        $this->assertSame(2022, $run->cycle);
        $this->assertSame(3, $run->evaluations_saved);
        $pref = Agency::where('kind', 'prefeitura')->sole();
        $this->assertSame('Prefeitura Municipal de Abadia de Goiás', $pref->name);
        $this->assertSame('GO', $pref->uf);
        $eval = $pref->evaluations->sole();
        $this->assertSame('Elevado', $eval->level);
        $this->assertSame('Intermediário*', $eval->level_raw);
        $this->assertSame(82.0, $eval->transparency_index);
        $this->assertTrue($eval->validated);
        $this->assertSame('outro', Agency::where('uf', 'MG')->sole()->kind);
        $this->assertDatabaseMissing('evaluations', ['source_ref' => 'fulano@tce.go.gov.br']);
    }

    public function test_liga_os_ciclos_pelo_codigo_e_pelo_municipio(): void
    {
        $this->importAll();

        $this->assertSame(7, Agency::count());
        $pref = Agency::where('pntp_entity_id', 1)->sole();
        $this->assertSame([2022, 2025, 2026], $pref->evaluations->pluck('cycle')->all());
        $this->assertSame(5200050, $pref->municipality_ibge);
        $this->assertSame('Intermediário', $pref->latest_level);
        $this->assertSame('Ouro', $pref->previous_level);
        $this->assertSame(70.0, $pref->latest_index);
        $this->assertSame('https://abadiadegoias.go.gov.br', $pref->site);

        $camara = Agency::where('pntp_entity_id', 2)->sole();
        $this->assertSame(3, $camara->evaluations->count(), 'A câmara de 2022 foi ligada ao código da entidade de 2025.');
        $this->assertSame(85.71, $camara->evaluations->last()->essentials, 'Em 2026 vale o percentual de essenciais da revisão.');
        $this->assertNull($camara->evaluations->firstWhere('cycle', 2025)->essentials, 'Percentual acima de 100% é erro do arquivo.');
        $this->assertNull($camara->evaluations->firstWhere('cycle', 2025)->site);
    }

    public function test_corrige_acentos_do_arquivo_de_2026_e_acha_municipio_pelo_nome(): void
    {
        $this->importAll();

        $this->assertSame('Câmara Municipal de Abadia de Goiás', Agency::where('pntp_entity_id', 2)->value('name'));
        $this->assertSame('Intermediário', Evaluation::where('cycle', 2026)->whereHas('agency', fn ($q) => $q->where('pntp_entity_id', 1))->value('level'));
        $this->assertSame(0, Agency::where('name', 'like', '%√%')->count());

        // Entidade nova em 2026 cujo município já existe: liga pelo nome.
        $nova = Agency::where('pntp_entity_id', 99)->sole();
        $this->assertSame(3106200, $nova->municipality_ibge);
        $this->assertNotSame(Agency::where('pntp_entity_id', 4)->value('id'), $nova->id, 'Código diferente é outro órgão.');
        // Município que não existe em nenhum ciclo anterior fica sem IBGE.
        $this->assertNull(Agency::where('pntp_entity_id', 5)->value('municipality_ibge'));
    }

    public function test_nao_avaliado_fica_registrado_sem_nota(): void
    {
        app(Importer::class)->import($this->sheet2025());

        $eval = Agency::where('pntp_entity_id', 3)->sole()->evaluations->sole();
        $this->assertFalse($eval->evaluated);
        $this->assertSame('Não avaliado', $eval->level);
        $this->assertNull($eval->transparency_index);
        $this->assertSame('consorcio', $eval->agency->kind);
    }

    public function test_reimportar_substitui_o_ciclo_sem_duplicar(): void
    {
        $this->importAll();
        $agencies = Agency::count();
        $evaluations = Evaluation::count();

        app(Importer::class)->import($this->sheet2026());

        $this->assertSame($agencies, Agency::count());
        $this->assertSame($evaluations, Evaluation::count());
        $this->assertSame(4, ImportRun::latest('id')->first()->evaluations_saved);
    }

    public function test_aceita_o_zip_dos_dados_abertos(): void
    {
        $zipPath = sys_get_temp_dir().'/dados_pntp_2026_'.getmypid().'.zip';
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFile($this->sheet2026(), 'dados_2026/avaliacoes_pntp_2026.xlsx');
        $zip->addFromString('dados_2026/respostas/respostas_GO_2026.xlsx', 'x');
        $zip->close();

        $run = app(Importer::class)->import($zipPath);

        $this->assertSame(2026, $run->cycle);
        $this->assertSame(4, $run->evaluations_saved);
        $this->assertEqualsCanonicalizing(['Intermediário' => 1, 'Elevado' => 1, 'Inicial' => 1, 'Diamante' => 1], $run->level_counts);
        @unlink($zipPath);
    }

    public function test_recusa_planilha_de_outro_formato(): void
    {
        $path = $this->sheet('avaliacoes_pntp_2027.xlsx', ['coluna', 'outra'], [['a', 'b']]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Formato de planilha não reconhecido');
        app(Importer::class)->import($path);
    }

    public function test_municipios_ficam_cadastrados_uma_vez(): void
    {
        $this->importAll();

        $this->assertSame(2, Municipality::count());
        $this->assertSame('Abadia de Goiás', Municipality::find(5200050)->name);
    }
}
