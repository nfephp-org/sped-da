<?php

namespace NFePHP\DA\Tests\Legacy;

use NFePHP\DA\Legacy\Pdf;
use PHPUnit\Framework\TestCase;

class PdfTest extends TestCase
{
    public function testTextBoxImprimeTravessaoEMeiaRiscaEmWinAnsi()
    {
        $pdf = new Pdf('P', 'mm', 'A4');
        $pdf->setCompression(false);
        $pdf->addPage();
        $pdf->textBox(10, 10, 100, 5, 'Campo vazio — código – descrição', ['font' => 'helvetica', 'size' => 8, 'style' => '']);

        $conteudo = $pdf->getPdf();

        $this->assertStringContainsString("(Campo vazio \x97 c\xF3digo \x96 descri\xE7\xE3o) Tj", $conteudo);
    }

    public function testTextBoxMantemTextoJaCodificadoEmWindows1252()
    {
        $pdf = new Pdf('P', 'mm', 'A4');
        $pdf->setCompression(false);
        $pdf->addPage();
        $pdf->textBox(10, 10, 100, 5, "Emiss\xE3o", ['font' => 'helvetica', 'size' => 8, 'style' => '']);

        $this->assertStringContainsString("(Emiss\xE3o) Tj", $pdf->getPdf());
    }

    public function testTextBoxMantemByteDeAntesParaCaracteresDeControleDeXmlCorrompido()
    {
        //"MOSSORÓ" codificado duas vezes: "Ã" seguido do controle U+0093
        $pdf = new Pdf('P', 'mm', 'A4');
        $pdf->setCompression(false);
        $pdf->addPage();
        $pdf->textBox(10, 10, 100, 5, "MOSSOR\u{00C3}\u{0093} \u{2014} RN", ['font' => 'helvetica', 'size' => 8, 'style' => '']);

        $this->assertStringContainsString("(MOSSOR\xC3\x93 \x97 RN) Tj", $pdf->getPdf());
    }
}
