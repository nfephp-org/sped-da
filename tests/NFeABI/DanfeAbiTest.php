<?php

namespace NFePHP\DA\Tests\NFeABI;

use NFePHP\DA\NFeABI\DanfeAbi;
use PHPUnit\Framework\TestCase;
use Smalot\PdfParser\Parser;

class DanfeAbiTest extends TestCase
{
    public function testGeraDanfeAbiRetratoEmFolhaUnicaComBlocosNaOrdemDaNt(): void
    {
        $pdf = (new DanfeAbi($this->xml()))->render();
        $document = (new Parser())->parseContent($pdf);
        $text = $this->normalize($document->getText());

        $this->assertCount(1, $document->getPages());
        $this->assertSame([595.28, 841.89], $this->pageSize($pdf));
        $this->assertStringContainsString('DANFE-ABI', $text);
        $this->assertStringContainsString('FOLHA 1/1', $text);
        $this->assertStringContainsString('Nº 000.000.123', $text);
        $this->assertStringContainsString('SÉRIE 001', $text);
        $this->assertStringContainsString('4126 1012 ABC3 4501 DE35 7700 1000 0001 2310 1234 5674', $text);
        $this->assertStringContainsString('CNPJ: 12.ABC.345/01DE-35', $text);
        $this->assertStringContainsString('141260000012345 – 16/10/2026 10:15:32', $text);
        $this->assertStringContainsString('04 – Permuta', $text);
        $this->assertStringContainsString('13 – Permuta envolvendo exclusivamente bens imóveis (com ou sem torna)', $text);
        $this->assertStringContainsString('1 – Regime regular', $text);
        $this->assertStringContainsString('60,0000%', $text);
        $this->assertStringContainsString('1.250,50', $text);
        $this->assertStringContainsString('R$ 1.500.000,00', $text);
        $this->assertStringContainsString('0,9000%', $text);
        $this->assertStringContainsString('R$ 906.600,00', $text);
        $this->assertStringContainsString('Contrato: CT-2026-0001', $text);
        $this->assertStringContainsString('Uso exclusivo do fisco.', $text);
        $this->assertStringContainsString('Consulte pela chave de acesso em: www.fazenda.pr.gov.br/nfeabi/consulta', $text);

        $ordem = [
            'IDENTIFICAÇÃO DA NF-E ABI',
            'TRANSMITENTES',
            'ADQUIRENTES',
            'IDENTIFICAÇÃO DO IMÓVEL',
            'INFORMAÇÕES DA OPERAÇÃO',
            'PAGAMENTO INICIALMENTE PREVISTO',
            'CÁLCULO DO IBS E DA CBS (DECLARANTE)',
            'DADOS ADICIONAIS',
        ];
        $posicao = -1;
        foreach ($ordem as $titulo) {
            $atual = strpos($text, $titulo, $posicao + 1);
            $this->assertNotFalse($atual, $titulo);
            $this->assertGreaterThan($posicao, $atual, $titulo);
            $posicao = $atual;
        }
    }

    public function testImprimeCamposVaziosComTravessaoEmWinAnsi(): void
    {
        $pdf = (new DanfeAbi($this->xml()))->render();
        $operators = $this->decompressedPdfOperators($pdf);

        $this->assertStringContainsString("(\x97) Tj", $operators);
        $this->assertStringContainsString("(04 \x96 Permuta) Tj", $operators);
        $this->assertStringNotContainsString('(?) Tj', $operators);
    }

    public function testUsaPaisagemQuandoTpImpForDoisComParticipantesLadoALado(): void
    {
        $xml = str_replace('<tpImp>1</tpImp>', '<tpImp>2</tpImp>', $this->xml());
        $pdf = (new DanfeAbi($xml))->render();
        $text = $this->textFromPdf($pdf);

        $this->assertSame([841.89, 595.28], $this->pageSize($pdf));
        $this->assertStringContainsString('TRANSMITENTES E ADQUIRENTES', $text);
        $this->assertStringContainsString('CONTRIB.', $text);
        $this->assertStringContainsString('PERMUTA C/ TORNA', $text);
        $this->assertStringNotContainsString('1 – Regime regular', $text);
    }

    public function testOrientacaoInformadaEmPrintParametersPrevaleceSobreTpImp(): void
    {
        $danfe = new DanfeAbi($this->xml());
        $danfe->printParameters('L', 'A4', 2, 2);

        $this->assertSame([841.89, 595.28], $this->pageSize($danfe->render()));
    }

    public function testRespeitaMargemMinimaDeCincoMilimetrosMesmoComMargemMenor(): void
    {
        $danfe = new DanfeAbi($this->xml());
        $danfe->printParameters('', 'A4', 2, 2);
        $operators = $this->decompressedPdfOperators($danfe->render());

        preg_match_all('/([0-9.]+) ([0-9.]+) ([0-9.]+) (-?[0-9.]+) re [SfB]/', $operators, $rects, PREG_SET_ORDER);
        $this->assertNotEmpty($rects);
        foreach ($rects as $rect) {
            [$x, $y, $w, $h] = $this->pdfRectToMillimeters($rect);
            $this->assertGreaterThanOrEqual(4.99, $x);
            $this->assertLessThanOrEqual(205.01, $x + $w);
            $this->assertGreaterThanOrEqual(4.99, $y);
            $this->assertLessThanOrEqual(292.01, $y + $h);
        }
    }

    public function testUsaFontesComTamanhoMinimoDaNt(): void
    {
        $operators = $this->decompressedPdfOperators((new DanfeAbi($this->xml()))->render());

        $this->assertGreaterThanOrEqual(5.0, $this->minimumFontSize($operators));
        $this->assertGreaterThanOrEqual(7.0, $this->textFontSize($operators, 'JOÃO DA SILVA'));
        $this->assertGreaterThanOrEqual(7.0, $this->textFontSize($operators, 'Uso exclusivo do fisco.'));
    }

    public function testCodigoDeBarrasEQrCodeRespeitamDimensoesDaNt(): void
    {
        $operators = $this->decompressedPdfOperators((new DanfeAbi($this->xml()))->render());
        $imagens = $this->imageSizes($operators);

        $this->assertCount(1, $imagens);
        $this->assertGreaterThanOrEqual(25.0, $imagens[0][0]);
        $this->assertEqualsWithDelta($imagens[0][0], $imagens[0][1], 0.01);

        //cada barra do Code 128 é um retângulo preenchido de 10 mm de altura
        preg_match_all('/([0-9.]+) ([0-9.]+) ([0-9.]+) (-?[0-9.]+) re f/', $operators, $barras, PREG_SET_ORDER);
        $alturas = [];
        $xs = [];
        foreach ($barras as $barra) {
            [$x, , $w, $h] = $this->pdfRectToMillimeters($barra);
            if (abs($h - 10.0) < 0.05) {
                $alturas[] = $h;
                $xs[] = $x;
                $xs[] = $x + $w;
            }
        }
        $this->assertNotEmpty($alturas);
        $this->assertLessThanOrEqual(80.0, max($xs) - min($xs));
    }

    public function testNaoGeraDanfeQuandoTpImpForZero(): void
    {
        $xml = str_replace('<tpImp>1</tpImp>', '<tpImp>0</tpImp>', $this->xml());

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('tpImp=0');
        (new DanfeAbi($xml))->render();
    }

    public function testNaoGeraDanfeParaNfeAbiDeTransicao(): void
    {
        $xml = str_replace('<tpNF>1</tpNF>', '<tpNF>2</tpNF>', $this->xml());

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('transição');
        (new DanfeAbi($xml))->render();
    }

    public function testRecusaXmlQueNaoSejaNfeAbiModelo77(): void
    {
        $xml = str_replace('<mod>77</mod>', '<mod>55</mod>', $this->xml());

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('modelo 77');
        new DanfeAbi($xml);
    }

    public function testRecusaXmlInvalido(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('inválido');
        new DanfeAbi('<nfeabiProc><NFeABI>');
    }

    public function testImprimeMensagemDeHomologacaoNasInformacoesComplementares(): void
    {
        $text = $this->textFromPdf(
            (new DanfeAbi(file_get_contents(TEST_FIXTURES . 'xml/nfeabi-homologacao.xml')))->render()
        );

        $this->assertStringContainsString(
            'INFORMAÇÕES COMPLEMENTARES EMITIDA EM AMBIENTE DE HOMOLOGAÇÃO – SEM VALOR FISCAL',
            $text
        );
        $this->assertStringContainsString('0 – Simplificado', $text);
        $this->assertStringContainsString('3522600000000014 – 10/11/2026 13:51:20', $text);
        $this->assertStringContainsString('11.222.333/0001-81', $text);
        $this->assertStringContainsString('529.982.247-25', $text);
        $this->assertStringContainsString('0,0500%', $text);
        $this->assertStringNotContainsString('NÃO AUTORIZADA', $text);
    }

    public function testContingenciaOffLineSemProtocoloImprimeMensagensObrigatorias(): void
    {
        $xml = preg_replace('/<protNFeABI.*<\/protNFeABI>/s', '', $this->xml());
        $xml = str_replace(
            '<tpEmis>1</tpEmis>',
            '<tpEmis>9</tpEmis>',
            $xml
        );
        $xml = str_replace(
            '<verProc>sped-da-teste</verProc>',
            '<verProc>sped-da-teste</verProc><gCont><dhCont>2026-10-16T09:00:00-03:00</dhCont>'
            . '<xJust>Falha de comunicação com a SEFAZ autorizadora</xJust></gCont>',
            $xml
        );
        $pdf = (new DanfeAbi($xml))->render();
        $text = $this->textFromPdf($pdf);
        $imagens = $this->imageSizes($this->decompressedPdfOperators($pdf));

        $this->assertStringContainsString('EMITIDA EM CONTINGÊNCIA OFF-LINE – PENDENTE DE AUTORIZAÇÃO', $text);
        $this->assertStringContainsString(
            'CONTINGÊNCIA OFF-LINE: 16/10/2026 09:00:00 – Falha de comunicação com a SEFAZ autorizadora',
            $text
        );
        $this->assertStringNotContainsString('NÃO AUTORIZADA', $text);
        $this->assertGreaterThanOrEqual(35.0, $imagens[0][0]);
    }

    public function testDocumentoSemProtocoloImprimeMarcaDaguaDeNaoAutorizada(): void
    {
        $xml = preg_replace('/<protNFeABI.*<\/protNFeABI>/s', '', $this->xml());
        $text = $this->textFromPdf((new DanfeAbi($xml))->render());

        $this->assertStringContainsString('NF-e ABI NÃO AUTORIZADA', $text);
        $this->assertStringContainsString('SEM VALOR FISCAL', $text);
    }

    public function testImprimeMarcaDaguaDeCancelamentoQuandoSinalizado(): void
    {
        $danfe = new DanfeAbi($this->xml());
        $danfe->setCancelFlag(true);
        $text = $this->textFromPdf($danfe->render());

        $this->assertStringContainsString('NF-e ABI CANCELADA', $text);
    }

    public function testImprimeCamposDaNt2026001QuandoInformados(): void
    {
        $chave = '41261012ABC34501DE35770010000000991012345670';
        $xml = $this->xml();
        $xml = str_replace(
            '<finNFe>1</finNFe>',
            '<finNFe>1</finNFe><tpPagAnt>2</tpPagAnt>',
            $xml
        );
        $xml = str_replace(
            '<emit>',
            '<gPagAntecipado><chNFePagAnt>' . $chave . '</chNFePagAnt></gPagAntecipado><emit>',
            $xml
        );
        $xml = str_replace(
            '<nIncra>INCRA123456</nIncra>',
            '<nIncra>INCRA123456</nIncra><indRIP>1</indRIP><nRIP>RIP-0001</nRIP>',
            $xml
        );
        $xml = str_replace(
            '<gIncorpLote><indIncorpLote>0</indIncorpLote></gIncorpLote>',
            '<gIncorpLote><indIncorpLote>2</indIncorpLote><CNPJempImob>12ABC34501DE35</CNPJempImob>'
            . '<cCIBObra>CIBOBRA1</cCIBObra><CNO>900001234567</CNO></gIncorpLote>',
            $xml
        );
        $xml = str_replace(
            '<vOperacIndiv>900000.00</vOperacIndiv><vRedAjusteIndiv>',
            '<gInfPagAntecip><vPagAntecip>100000.00</vPagAntecip><dtPagAntecip>2026-09-01</dtPagAntecip>'
            . '<indCNPJempImob>1</indCNPJempImob><CNPJempImob>12ABC34501DE35</CNPJempImob></gInfPagAntecip>'
            . '<vOperacIndiv>900000.00</vOperacIndiv><vRedAjusteIndiv>',
            $xml
        );

        $text = $this->textFromPdf((new DanfeAbi($xml))->render());

        $this->assertStringContainsString('2 – Fornecimento com pagamento realizado anteriormente', $text);
        $this->assertStringContainsString('NF-e ABI DE PAGAMENTO ANTECIPADO: 4126 1012 ABC3 4501 DE35 7700 1000 0000 9910 1234 5670', $text);
        $this->assertStringContainsString('RIP-0001', $text);
        $this->assertStringContainsString('2 – Alienação decorrente de loteamento ou desmembramento', $text);
        $this->assertStringContainsString('CIBOBRA1', $text);
        $this->assertStringContainsString('900001234567', $text);
        $this->assertStringContainsString('VALOR DO PAGAMENTO ANTECIPADO', $text);
        $this->assertStringContainsString('R$ 100.000,00', $text);
        $this->assertStringContainsString('01/09/2026', $text);
    }

    public function testImprimeChavesReferenciadasNasInformacoesComplementares(): void
    {
        $xml = str_replace(
            '</ide>',
            '</ide><NFref><refNFeABI>41261012ABC34501DE35770010000000981012345678</refNFeABI></NFref>',
            $this->xml()
        );

        $text = $this->textFromPdf((new DanfeAbi($xml))->render());

        $this->assertStringContainsString(
            'NF-e ABI REFERENCIADA: 4126 1012 ABC3 4501 DE35 7700 1000 0000 9810 1234 5678',
            $text
        );
    }

    public function testListaParticipantesNaOrdemDoNumeroSequencial(): void
    {
        $xml = str_replace('nTransmit="1"', 'nTransmit="9"', $this->xml());
        $text = $this->textFromPdf((new DanfeAbi($xml))->render());

        $this->assertLessThan(
            strpos($text, 'INCORPORADORA EXEMPLO ABI LTDA 60,0000%'),
            strpos($text, 'JOÃO DA SILVA')
        );
    }

    public function testPaginaComCabecalhoERodapeRepetidosEContinuacoes(): void
    {
        $transmitentes = '';
        for ($i = 1; $i <= 99; $i++) {
            $transmitentes .= '<transmit nTransmit="' . $i . '"><CPF>' . sprintf('%011d', 10000000000 + $i)
                . '</CPF><xNome>TRANSMITENTE NUMERO ' . $i . '</xNome><pTransIndiv>1.0000</pTransIndiv>'
                . '<indContrib>0</indContrib></transmit>';
        }
        $xml = preg_replace('/<transmit .*<\/transmit>/s', $transmitentes, $this->xml());
        $infCpl = trim(str_repeat('Texto longo de informações complementares para forçar a continuação. ', 70));
        $xml = str_replace(
            '<infCpl>Imóvel objeto da matrícula nº 123.456.</infCpl>',
            '<infCpl>' . $infCpl . ' FIM DO TEXTO.</infCpl>',
            $xml
        );

        $pdf = (new DanfeAbi($xml))->render();
        $document = (new Parser())->parseContent($pdf);
        $pages = $document->getPages();
        $total = count($pages);

        $this->assertGreaterThan(1, $total);
        foreach ($pages as $i => $page) {
            $text = $this->normalize($page->getText());
            $this->assertStringContainsString('FOLHA ' . ($i + 1) . '/' . $total, $text);
            $this->assertStringContainsString('IDENTIFICAÇÃO DA NF-E ABI', $text);
            $this->assertStringContainsString('CONSULTA VIA QR CODE', $text);
            $this->assertStringContainsString('CONTINUA NO CORPO DA ÚLTIMA FOLHA', $text);
            if ($i + 1 < $total) {
                $this->assertStringContainsString('CONTINUA NA FOLHA ' . ($i + 2) . '/' . $total, $text);
                $this->assertStringNotContainsString('FIM DO TEXTO.', $text);
            }
        }
        $todas = $this->normalize($document->getText());
        $this->assertStringContainsString('TRANSMITENTES (CONTINUAÇÃO)', $todas);
        $this->assertStringContainsString('TRANSMITENTE NUMERO 99', $todas);
        $ultima = $this->normalize($pages[$total - 1]->getText());
        $this->assertStringContainsString('INFORMAÇÕES COMPLEMENTARES (CONTINUAÇÃO)', $ultima);
        $this->assertStringContainsString('FIM DO TEXTO.', $ultima);
        $this->assertCount($total, $this->imageSizes($this->decompressedPdfOperators($pdf)));
    }

    private function xml(): string
    {
        return file_get_contents(TEST_FIXTURES . 'xml/nfeabi.xml');
    }

    private function normalize(string $text): string
    {
        return preg_replace('/\s+/u', ' ', $text);
    }

    private function textFromPdf(string $pdf): string
    {
        return $this->normalize((new Parser())->parseContent($pdf)->getText());
    }

    /**
     * @return array{float, float}
     */
    private function pageSize(string $pdf): array
    {
        preg_match('/\/MediaBox \[0 0 ([0-9.]+) ([0-9.]+)\]/', $pdf, $match);

        return [(float) $match[1], (float) $match[2]];
    }

    private function decompressedPdfOperators(string $pdf): string
    {
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $matches);

        $operators = '';
        foreach ($matches[1] as $stream) {
            $decoded = @gzuncompress($stream);
            if ($decoded === false) {
                $decoded = @gzinflate(substr($stream, 2));
            }
            if ($decoded !== false && (strpos($decoded, ' BT ') !== false || strpos($decoded, ' re ') !== false)) {
                $operators .= $decoded . "\n";
            }
        }

        return $operators;
    }

    /**
     * Converte um retângulo do PDF (pontos, origem inferior) para milímetros a partir do topo
     * @param array<int, string> $rect
     * @return array{float, float, float, float}
     */
    private function pdfRectToMillimeters(array $rect): array
    {
        $scale = 72 / 25.4;
        $pageHeight = 297.0;
        $h = ((float) $rect[4]) / $scale;
        $y = $pageHeight - (((float) $rect[2]) / $scale);

        return [
            round(((float) $rect[1]) / $scale, 2),
            round($h < 0 ? $y : $y - $h, 2),
            round(((float) $rect[3]) / $scale, 2),
            round(abs($h), 2),
        ];
    }

    /**
     * @return array<int, array{float, float}> largura e altura, em milímetros, de cada imagem
     */
    private function imageSizes(string $operators): array
    {
        preg_match_all('/q ([0-9.]+) 0 0 ([0-9.]+) [0-9.]+ [0-9.]+ cm \/I\d+ Do Q/', $operators, $matches, PREG_SET_ORDER);
        $scale = 72 / 25.4;

        return array_map(function ($match) use ($scale) {
            return [((float) $match[1]) / $scale, ((float) $match[2]) / $scale];
        }, $matches);
    }

    private function textFontSize(string $operators, string $text): float
    {
        $encoded = '(' . mb_convert_encoding($text, 'Windows-1252', 'UTF-8') . ') Tj';
        $textPosition = strpos($operators, $encoded);
        if ($textPosition === false) {
            return 0.0;
        }
        preg_match_all('/BT \/F\d+ ([0-9.]+) Tf ET/', substr($operators, 0, $textPosition), $matches);

        return empty($matches[1]) ? 0.0 : (float) end($matches[1]);
    }

    private function minimumFontSize(string $operators): float
    {
        preg_match_all('/BT \/F\d+ ([0-9.]+) Tf ET/', $operators, $matches);

        return empty($matches[1]) ? 0.0 : min(array_map('floatval', $matches[1]));
    }
}
