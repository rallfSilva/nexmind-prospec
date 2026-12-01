<?php

namespace Tests\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/** Gera planilhas pequenas nos três formatos publicados pela Atricon. */
trait PntpSheets
{
    protected function sheet(string $name, array $header, array $rows): string
    {
        $dir = sys_get_temp_dir().'/pntp-tests-'.getmypid();
        @mkdir($dir);
        $path = $dir.'/'.$name;
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($header));
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        return $path;
    }

    protected function sheet2022(): string
    {
        return $this->sheet('avaliacoes_pntp_2022.xlsx',
            ['Código Formulário', 'Data Envio', 'Poder do Ente Público', 'Esfera', 'Órgão', 'Estado', 'Município', 'Avaliação Validada?', 'Avaliação Certificável?', 'Índice de Transparência', '% das Essenciais', 'Nível de Transparência', 'Preenchido por:', 'Nome Responsável', 'E-mail Responsável'],
            [
                ['GO001', '2022-05-06', 'Executivo', 'Municipal', 'Prefeitura', 'GOIÁS', 'ABADIA DE GOIÁS', '✔️', '❌', 0.82, 0.9, 'Intermediário*', 'Auditor', 'Fulano', 'fulano@tce.go.gov.br'],
                ['GO002', '2022-05-06', 'Legislativo', 'Municipal', 'Câmara dos Vereadores', 'GOIÁS', 'ABADIA DE GOIÁS', '❌', '❌', 0.41, 0.5, 'Básico', 'Auditor', 'Fulano', 'fulano@tce.go.gov.br'],
                ['MG001', '2022-05-06', 'Tribunal de Contas', 'Estadual', 'Tribunal de Contas do Estado', 'MINAS GERAIS', 'BELO HORIZONTE', '✔️', '✔️', 0.99, 1, 'Diamante', 'Auditor', 'Fulano', 'fulano@tce.mg.gov.br'],
            ]);
    }

    protected function sheet2025(): string
    {
        $h = ['id_avaliacao', 'Data Envio', 'Poder', 'Esfera', 'Unidade Gestora', 'UF', 'Código Entidade', 'ibge', 'Município', 'Autoavaliação', 'Avaliação Validada?', 'Avaliação Revisada?', 'Avaliação Certificável?', 'Índice de Transparência', '% das Essenciais', 'Nível de Transparência', '% de Variação de Índice', 'Variação por Índice', 'Histórico do Nível', 'Variação por Nível', 'Link Site Principal'];

        return $this->sheet('avaliacoes_pntp_2025.xlsx', $h, [
            [1, '2025-04-21', 'Executivo', 'Municipal', 'Prefeitura Municipal de Abadia de Goiás', 'Goiás', 1, 5200050, 'Abadia de Goiás', 'Sim', 'Sim', 'Não', 'Sim', 0.9, 1, 'Ouro', 0.1, 'Subiu', 'Elevado -> Ouro', 'Subiu', 'https://abadiadegoias.go.gov.br'],
            [2, '2025-04-21', 'Legislativo', 'Municipal', 'Câmara Municipal de Abadia de Goiás', 'Goiás', 2, 5200050, 'Abadia de Goiás', 'Sim', 'Não', 'Não', 'Não', 0.6, 2.2, 'Intermediário', 0.1, 'Subiu', 'Básico -> Intermediário', 'Subiu', '-'],
            [3, '-', 'Consórcios', 'Municipal', 'Consórcio Intermunicipal Vale Verde', 'Minas Gerais', 3, 3106200, 'Belo Horizonte', '-', '-', 'Não', '-', 0, '-', 'Não Avaliado', '-', '-', '-', '-', '-'],
            [4, '2025-04-21', 'Legislativo', 'Municipal', 'Câmara Municipal de Belo Horizonte', 'Minas Gerais', 4, 3106200, 'Belo Horizonte', 'Sim', 'Sim', 'Não', 'Sim', 0.77, 0.8, 'Elevado', 0, '-', ' -> Elevado', '-', 'https://www.cmbh.mg.gov.br'],
        ]);
    }

    protected function sheet2026(): string
    {
        $h = ['ano_exercicio', 'questionario_id', 'entidade_id', 'nome', 'uf', 'poder', 'esfera', 'autoavaliacao', 'validacao', 'revisao', 'indice_avaliacao', 'essenciais_avaliacao', 'obrigatorios_avaliacao', 'recomendados_avaliacao', 'nivel_avaliacao', 'indice_validacao', 'essenciais_validacao', 'obrigatorios_validacao', 'recomendados_validacao', 'nivel_validacao', 'indice_revisao', 'essenciais_revisao', 'obrigatorios_revisao', 'recomendados_revisao', 'nivel_revisao', 'indice_final', 'nivel_final', 'site'];
        // Nomes com a acentuação corrompida, como no arquivo oficial de 2026.
        $bad = fn (string $s) => self::macRoman($s);

        return $this->sheet('avaliacoes_pntp_2026.xlsx', $h, [
            [2026, 10, 1, $bad('Prefeitura Municipal de Abadia de Goiás'), 'GO', 'Executivo', 'Municipal', true, true, false, 90, 100, 80, 70, 'Ouro', 70, 60, 60, 60, $bad('Intermediário'), 0, 0, 0, 0, '', 70, $bad('Intermediário'), 'https://abadiadegoias.go.gov.br'],
            [2026, 11, 2, $bad('Câmara Municipal de Abadia de Goiás'), 'GO', 'Legislativo', 'Municipal', true, true, true, 80, 90, 80, 70, 'Elevado', 80, 90, 80, 70, 'Elevado', 79.5, 85.71, 80, 70, 'Elevado', 79.5, 'Elevado', ''],
            [2026, 12, 99, $bad('Câmara Municipal de Belo Horizonte'), 'MG', 'Legislativo', 'Municipal', true, false, false, 20, 10, 10, 10, 'Inicial', 0, 0, 0, 0, '', 0, 0, 0, 0, '', 20, 'Inicial', ''],
            [2026, 13, 5, $bad('Prefeitura Municipal de São João'), 'MG', 'Executivo', 'Municipal', true, false, false, 96, 100, 95, 95, 'Diamante', 0, 0, 0, 0, '', 0, 0, 0, 0, '', 96, 'Diamante', ''],
        ]);
    }

    /** Reproduz a corrupção do arquivo de 2026: UTF-8 lido como Mac Roman. */
    protected static function macRoman(string $s): string
    {
        return iconv('MACINTOSH', 'UTF-8', $s);
    }
}
