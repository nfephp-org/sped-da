<?php

namespace NFePHP\DA\Tests;

use NFePHP\DA\NFe\DanfeRtc;
use PHPUnit\Framework\TestCase;
use Smalot\PdfParser\Parser;

class DanfeRtcCstTest extends TestCase
{
    /**
     * O CST do ICMS é precedido pela origem, mesmo quando o CST do IBS/CBS é 000.
     */
    public function testCstDoIcmsIncluiOrigemDaMercadoria()
    {
        foreach (['0' => '000', '3' => '300', '5' => '500'] as $origem => $esperado) {
            $xml = str_replace('<orig>0</orig>', '<orig>' . $origem . '</orig>', $this->fixture());
            $this->assertSame($esperado, $this->danfe($xml)->cst(0));
        }
    }

    /**
     * O CSOSN conserva os três dígitos e não é substituído pelo CST do IBS/CBS.
     */
    public function testCsosnIncluiOrigemDaMercadoria()
    {
        $xml = $this->fixture('nfe_rtc_itens.xml');
        $this->assertSame('0102', $this->danfe($xml)->cst(1));

        $xml = preg_replace(
            '#<ICMSSN102>.*?</ICMSSN102>#s',
            '<ICMSSN500><orig>0</orig><CSOSN>500</CSOSN></ICMSSN500>',
            $xml,
            1,
            $substituicoes
        );
        $this->assertSame(1, $substituicoes);
        $this->assertSame('0500', $this->danfe($xml)->cst(0));
    }

    /**
     * A ausência de ICMS não autoriza imprimir o CST de outro tributo nessa coluna.
     */
    public function testSemIcmsNaoExibeCstIbscbs()
    {
        $xml = preg_replace('#<ICMS>.*?</ICMS>#s', '', $this->fixture(), 1, $substituicoes);
        $this->assertSame(1, $substituicoes);
        $this->assertSame('', $this->danfe($xml)->cst(0));
    }

    public function testCstDoIcmsSemIbscbs()
    {
        $xml = preg_replace('#<IBSCBS>.*?</IBSCBS>#s', '', $this->fixture(), 1, $substituicoes);
        $this->assertSame(1, $substituicoes);
        $xml = str_replace('<orig>0</orig>', '<orig>5</orig>', $xml);
        $this->assertSame('500', $this->danfe($xml)->cst(0));
    }

    /**
     * O CST completo do ICMS aparece no PDF em retrato e em paisagem.
     */
    public function testCstDoIcmsImpressoNasDuasOrientacoes()
    {
        $xml = str_replace('<orig>0</orig>', '<orig>5</orig>', $this->fixture());
        foreach (['P', 'L'] as $orientacao) {
            $danfe = new DanfeRtc($xml);
            $danfe->printParameters($orientacao, 'A4');
            $texto = (new Parser())->parseContent($danfe->render())->getText();

            $this->assertStringContainsString('ABC123 - PRODUTO RTC', $texto);
            $this->assertMatchesRegularExpression('/(?<!\d)500(?!\d)/', $texto);
        }
    }

    private function fixture($nome = 'nfe_rtc_minimo.xml')
    {
        return file_get_contents(__DIR__ . '/fixtures/xml/' . $nome);
    }

    private function danfe($xml)
    {
        return new class ($xml) extends DanfeRtc {
            public function cst($i)
            {
                return $this->cstItem($this->det->item($i));
            }
        };
    }
}
