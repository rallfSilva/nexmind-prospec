<?php

namespace Tests\Unit;

use App\Pntp\Kind;
use App\Pntp\Level;
use App\Pntp\States;
use App\Pntp\Text;
use PHPUnit\Framework\TestCase;

class PntpHelpersTest extends TestCase
{
    public function test_niveis(): void
    {
        $this->assertSame('Elevado', Level::normalize('Intermediário*'));
        $this->assertSame('Básico', Level::normalize(' básico '));
        $this->assertSame('Não avaliado', Level::normalize('Não Avaliado'));
        $this->assertTrue(Level::hasSeal('Prata'));
        $this->assertFalse(Level::hasSeal('Elevado'));
        $this->assertTrue(Level::isBelowSilver('Elevado'));
        $this->assertSame(-1, Level::compare('Ouro', 'Intermediário'));
        $this->assertNull(Level::compare('Não avaliado', 'Ouro'));
    }

    public function test_corrige_acentos_corrompidos(): void
    {
        $this->assertSame('Câmara Municipal de São João', Text::fixEncoding(iconv('MACINTOSH', 'UTF-8', 'Câmara Municipal de São João')));
        $this->assertSame('Goiás', Text::fixEncoding('Goiás'));
        $this->assertSame('sao joao d alianca', Text::key("São João d'Aliança"));
    }

    public function test_estados(): void
    {
        $this->assertSame('GO', States::code('GOIÁS'));
        $this->assertSame('RN', States::code('Rio Grande do Norte'));
        $this->assertSame('DF', States::code('df'));
        $this->assertNull(States::code('Nárnia'));
    }

    public function test_tipos_de_orgao(): void
    {
        $this->assertSame('prefeitura', Kind::detect('Executivo', 'Municipal', 'Prefeitura Municipal de X'));
        $this->assertSame('camara', Kind::detect('Legislativo', 'Municipal', 'Câmara Municipal de X'));
        $this->assertSame('consorcio', Kind::detect('Consórcios', 'Municipal', 'CIS Vale'));
        $this->assertSame('estatal', Kind::detect('Estatais Dependentes', 'Estadual', 'Companhia X'));
        $this->assertSame('outro', Kind::detect('Executivo', 'Municipal', 'Instituto de Previdência de X'));
        $this->assertSame('São Félix do Xingu', Kind::municipalityFromName('Prefeitura Municipal de São Félix do Xingu'));
        $this->assertSame('Assú', Kind::municipalityFromName('Câmara Municipal de Assú'));
    }
}
