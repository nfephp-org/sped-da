<?php

namespace NFePHP\DA\Tests\NFe;

use NFePHP\DA\NFe\DanfeSimplificadoTipo2;
use PHPUnit\Framework\TestCase;

/**
 * NT 2026.003 — DANFE Simplificado Tipo 2 (tpImp=6).
 *
 * @see https://github.com/nfephp-org/sped-da/issues/668
 */
class DanfeSimplificadoTipo2Test extends TestCase
{
    public function testRenderRtcComIbscbs(): void
    {
        $pdf = $this->render('nfe_danfe_simplificado_tipo2.xml');
        $this->assertStringStartsWith('%PDF', $pdf);
        $texto = $this->textoDoPdf($pdf);
        $this->assertStringContainsString('DANFE Simplificado Tipo 2', $texto);
        $this->assertStringContainsString('CBS', $texto);
        $this->assertStringContainsString('IBS', $texto);
        $this->assertStringContainsString('IS', $texto);
        $this->assertStringContainsString('Protocolo', $texto);
    }

    public function testRenderClassicoSemRtcOmiteDivisaoIIIA(): void
    {
        $pdf = $this->render('nfe_danfe_simplificado_tipo2_classico.xml');
        $texto = $this->textoDoPdf($pdf);
        $this->assertStringContainsString('DANFE Simplificado Tipo 2', $texto);
        $this->assertStringNotContainsString('(+) CBS', $texto);
        $this->assertStringNotContainsString('(+) IBS', $texto);
    }

    public function testContingenciaImprimeDuasVias(): void
    {
        $xml = file_get_contents(TEST_FIXTURES . 'xml/nfe_danfe_simplificado_tipo2_contingencia.xml');
        $danfe = new DanfeSimplificadoTipo2($xml);
        $danfe->setOffLineDoublePrint(true);
        $pdf = $danfe->render();
        $texto = $this->textoDoPdf($pdf);
        $this->assertStringContainsString('EMITIDA EM CONTING', $texto);
        $this->assertStringContainsString('Via do Estabelecimento', $texto);
        // FPDF marca página com /Count
        $this->assertGreaterThanOrEqual(2, substr_count($pdf, '/Type /Page'));
    }

    public function testRejeitaModeloDiferenteDe55(): void
    {
        $this->expectException(\Exception::class);
        $xml = file_get_contents(TEST_FIXTURES . 'xml/nfe.xml');
        // nfe.xml do pacote pode ser 55; força 65
        $xml = preg_replace('#<mod>\\d+</mod>#', '<mod>65</mod>', $xml, 1);
        new DanfeSimplificadoTipo2($xml);
    }

    private function render(string $file): string
    {
        $xml = file_get_contents(TEST_FIXTURES . 'xml/' . $file);
        return (new DanfeSimplificadoTipo2($xml))->render();
    }

    private function textoDoPdf(string $pdf): string
    {
        preg_match_all('/stream\\r?\\n(.*?)\\r?\\nendstream/s', $pdf, $streams);
        $texto = '';
        foreach ($streams[1] as $stream) {
            $conteudo = @gzuncompress($stream);
            $texto .= $conteudo === false ? $stream : $conteudo;
        }
        return $texto;
    }
}
