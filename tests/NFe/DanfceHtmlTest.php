<?php

namespace NFePHP\DA\Tests\NFe;

use DOMDocument;
use DOMXPath;
use InvalidArgumentException;
use NFePHP\DA\NFe\Danfce;
use NFePHP\DA\NFe\DanfceHtml;
use PHPUnit\Framework\TestCase;

class DanfceHtmlTest extends TestCase
{
    private function xml(): string
    {
        return file_get_contents(TEST_FIXTURES . 'xml/nfce_html.xml');
    }

    public function testRendersFiscalInformationAsEscapedHtml(): void
    {
        $html = (new DanfceHtml($this->xml()))->render();
        $this->assertStringStartsWith('<!DOCTYPE html>', $html);
        foreach ([
            '00.000.000/0001-91', 'EMITENTE DE TESTE', 'Sala 1', '123456789',
            'Documento Auxiliar da Nota Fiscal de Consumidor Eletrônica',
            'ITEM-1', '1,2500', '10,1234', '12,65', '15,50', '10,00', '6,00', '0,50',
            'FRETE', 'SEGURO', 'OUTRAS DESPESAS', 'DESCONTO',
            'CONSUMIDOR CPF:', 'CONSUMIDOR DE TESTE', 'Rua de Entrega', 'Casa B',
            '04/12/2026 10:00:00 -03:00', '135260000000001', '04/12/2026 10:00:05 -03:00',
            'Mensagem fiscal de teste', 'Mensagem da autorização', 'Fonte: TESTE.', '3,10',
            'SEM VALOR FISCAL', 'Informação adicional do produto',
            '3526 1200 0000 0000 0191 6500 1000 0000 0110 0000 0010',
        ] as $text) {
            $this->assertStringContainsString(mb_strtoupper($text), mb_strtoupper(strip_tags($html)));
        }
        $this->assertStringContainsString('width:80mm', $html);
    }

    public function testEmbedsQrCodeFromTheOriginalXmlUrlWithoutChangingVersionOrParameters(): void
    {
        foreach (['2|2|1|TESTE', '3|2'] as $parameters) {
            $xml = str_replace('2|2|1|TESTE', $parameters, $this->xml());
            $html = (new DanfceHtml($xml))->render();
            $dom = new DOMDocument();
            @$dom->loadHTML($html);
            $xpath = new DOMXPath($dom);
            $link = $xpath->query('//div[contains(@class,"qr")]/a')->item(0);
            $url = 'https://example.test/nfce/qrcode?p=35261200000000000191650010000000011000000010|'
                . $parameters;
            $this->assertSame($url, $link->getAttribute('href'));
            $src = $link->getElementsByTagName('img')->item(0)->getAttribute('src');
            $this->assertStringStartsWith('data:image/png;base64,', $src);
            $png = base64_decode(explode(',', $src, 2)[1]);
            $this->assertSame("\x89PNG\r\n\x1a\n", substr($png, 0, 8));
            $size = getimagesizefromstring($png);
            $this->assertSame($size[0], $size[1]);
            $this->assertGreaterThan(100, $size[0]);
        }
    }

    public function testOfflineCopiesDoNotMutateTheSelectedCopyOrRenderingState(): void
    {
        $xml = preg_replace('#<protNFe.*?</protNFe>#s', '', $this->xml());
        $xml = str_replace('<tpEmis>1</tpEmis>', '<tpEmis>9</tpEmis>', $xml);
        $document = new DanfceHtml($xml);
        $html = $document->render();
        $this->assertSame(2, substr_count($html, '<article '));
        $this->assertSame(4, substr_count($html, 'Pendente de autorização'));
        $this->assertStringContainsString('Via Consumidor', $html);
        $this->assertStringContainsString('Via Estabelecimento', $html);
        $this->assertStringNotContainsString('Protocolo de autorização:', $html);
        $this->assertSame($html, $document->render());
        $document->setOffLineDoublePrint(false);
        $this->assertSame(1, substr_count($document->render(), '<article '));
        $document->setViaEstabelecimento();
        $this->assertStringNotContainsString('Via Consumidor', $document->render());
    }

    public function testHonorsPaperMarginFontResumeAndExtraContentSetters(): void
    {
        $document = new DanfceHtml($this->xml());
        $document->setPaperWidth(58);
        $document->setMargins(4);
        $document->setFont('arial');
        $document->setPrintResume(true);
        $document->setExtraContent('<script>extra</script>');
        $document->creditsIntegratorFooter('<b>Integrador de teste</b>');
        $html = $document->render();
        $this->assertStringContainsString('width:58mm;padding:4mm;font-family:Arial', $html);
        $this->assertStringNotContainsString('ITEM-1', $html);
        $this->assertStringContainsString('15,50', $html);
        $this->assertStringContainsString('&lt;script&gt;extra&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;Integrador de teste&lt;/b&gt;', $html);
    }

    public function testCancellationUsesTheExistingStatusAndExplicitSetter(): void
    {
        $document = new DanfceHtml(str_replace('<cStat>100</cStat>', '<cStat>101</cStat>', $this->xml()));
        $this->assertStringContainsString('NFC-e CANCELADA', $document->render());
        $document = new DanfceHtml($this->xml());
        $document->setAsCanceled();
        $this->assertStringContainsString('NFC-e CANCELADA', $document->render());
    }

    public function testEscapesXmlAndDoesNotCreateUnsafeConsultationLinks(): void
    {
        $xml = str_replace('Mensagem fiscal de teste', '&lt;script&gt;alert(1)&lt;/script&gt;', $this->xml());
        $xml = str_replace('https://example.test/nfce/consulta', 'javascript:alert(1)', $xml);
        $html = (new DanfceHtml($xml))->render();
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
    }

    public function testRejectsMissingQrCodeInsteadOfSilentlyOmittingIt(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $xml = preg_replace('#<qrCode>.*?</qrCode>#s', '', $this->xml());
        (new DanfceHtml($xml))->render();
    }

    public function testSupportsUnidentifiedForeignConsumerAndCpfIssuer(): void
    {
        $xml = preg_replace('#<dest>.*?</dest>#s', '', $this->xml());
        $this->assertStringContainsString('CONSUMIDOR NÃO IDENTIFICADO', (new DanfceHtml($xml))->render());
        $xml = str_replace('<entrega>', '<dest><idEstrangeiro>PASSPORT-TEST</idEstrangeiro></dest><entrega>', $xml);
        $xml = str_replace('<CNPJ>00000000000191</CNPJ>', '<CPF>00000000000</CPF>', $xml);
        $html = (new DanfceHtml($xml))->render();
        $this->assertStringContainsString('CPF: 000.000.000-00', $html);
        $this->assertStringContainsString('CONSUMIDOR Id. Estrangeiro: PASSPORT-TEST', $html);
    }

    public function testRejectsDoctypeInUtf8AndUtf16Xml(): void
    {
        foreach (['UTF-8', 'UTF-16'] as $encoding) {
            $xml = str_replace('encoding="UTF-8"', 'encoding="' . $encoding . '"', $this->xml());
            $xml = str_replace('<nfeProc ', '<!DOCTYPE nfeProc [<!ENTITY marker "TESTE">]><nfeProc ', $xml);
            $xml = iconv('UTF-8', $encoding, $xml);
            try {
                (new DanfceHtml($xml))->render();
                $this->fail('Documento com DTD não deve gerar HTML.');
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString('DTD não permitido', $exception->getMessage());
            }
        }
    }

    public function testPdfRendererIsStillAvailableAndReturnsPdf(): void
    {
        $pdf = (new Danfce($this->xml()))->render();
        $this->assertStringStartsWith('%PDF-', $pdf);
    }
}
