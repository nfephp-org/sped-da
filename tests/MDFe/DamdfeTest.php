<?php

namespace NFePHP\DA\Tests\MDFe;

use NFePHP\DA\MDFe\Damdfe;
use NFePHP\DA\Tests\Utils;
use PHPUnit\Framework\TestCase;

class DamdfeTest extends TestCase
{
    public function test_imprimir_damdfe(): void
    {
        $pathXml = TEST_FIXTURES . 'xml' . DIRECTORY_SEPARATOR . 'mdfe_modelo_nao_valido.xml';
        $pathPdf = TEST_FIXTURES . 'pdf' . DIRECTORY_SEPARATOR;
        $pdfName = 'mdfe_modelo_nao_valido.pdf';

        if (file_exists($pathPdf . $pdfName)) {
            unlink($pathPdf . $pdfName);
        }

        $xmlFile = file_get_contents($pathXml);

        $damdfe = new Damdfe($xmlFile, 'P', 'A4', '', 'F', $pathPdf);
        $pdfContent = $damdfe->render();

        if ($pdfContent) {
            file_put_contents($pathPdf . $pdfName, $pdfContent);
        }

        $this->assertFileExists($pathPdf . $pdfName);
    }

    /**
     * Os documentos da MDF-e (NF-e, CT-e e outras MDF-e) não devem aparecer quando a MDF-e foi autorizada
     */
    public function test_nao_incluir_documentos(): void
    {
        $damdfe = new Damdfe(file_get_contents(TEST_FIXTURES . 'xml/mdfe.xml'));
        $damdfe->setExibirDocumentosVinculados(false);
        $pdf = $damdfe->render();
        $this->assertFalse(Utils::pdfContemTexto($pdf, '53250509231544000139550010000568821095071500'));
    }

    /**
     * Os documentos da MDF-e (NF-e, CT-e e outras MDF-e) devem aparecer quando a MDF-e foi emitida em contingência
     */
    public function test_incluir_documentos_emitida_em_contingencia(): void
    {
        $damdfe = new Damdfe(file_get_contents(TEST_FIXTURES . 'xml/mdfe_contingencia.xml'));
        $pdf = $damdfe->render();
        $this->assertTrue(Utils::pdfContemTexto($pdf, '53250509231544000139550010000568821095071500'));
    }

    /**
     * O responsável pelo pagamento do Vale-Pedágio é informado por CNPJ ou por CPF,
     * conforme o xs:choice do schema, e ambos devem ser impressos
     */
    public function test_vale_pedagio_responsavel_pelo_pagamento(): void
    {
        $damdfe = new Damdfe(file_get_contents(TEST_FIXTURES . 'xml/mdfe_vale_pedagio.xml'));
        $pdf = $damdfe->render();
        $this->assertTrue(
            Utils::pdfContemTexto($pdf, '05405941000129'),
            'O CNPJ do responsável pelo pagamento não foi impresso'
        );
        $this->assertTrue(Utils::pdfContemTexto($pdf, '53250509231544000139550010000568821095071500'));
    }

    /**
     * O seguro traz o responsável (infResp/respSeg), mas o layout atual do DAMDFE não o imprime:
     * esse quadro foi revertido em 16/09 (a19f0aea). O teste garante que um XML com responsável
     * pelo seguro, emitente ou contratante, gera o PDF e imprime os dados do seguro
     */
    public function test_seguro_responsavel(): void
    {
        $damdfe = new Damdfe(file_get_contents(TEST_FIXTURES . 'xml/mdfe_seguro.xml'));
        $pdf = $damdfe->render();
        $this->assertNotEmpty($pdf, 'O DAMDFE não foi gerado com o responsável pelo seguro informado');
        $this->assertTrue(
            Utils::pdfContemTexto($pdf, 'SEGURADORA ALFA'),
            'O nome da seguradora não foi impresso'
        );
        $this->assertTrue(
            Utils::pdfContemTexto($pdf, 'SEGURADORA BETA'),
            'O nome da seguradora não foi impresso'
        );
    }

    /**
     * O grupo infSeg e o número da apólice são opcionais no schema, e a ausência deles
     * não deve interromper a geração do documento
     */
    public function test_seguro_sem_dados_opcionais(): void
    {
        $damdfe = new Damdfe(file_get_contents(TEST_FIXTURES . 'xml/mdfe_seguro.xml'));
        $pdf = $damdfe->render();
        /* o fixture traz um terceiro seguro apenas com o responsável, e os dois primeiros
           continuam impressos por completo */
        $this->assertTrue(
            Utils::pdfContemTexto($pdf, 'SEGURADORA ALFA'),
            'O nome da seguradora não foi impresso'
        );
        $this->assertTrue(
            Utils::pdfContemTexto($pdf, '2355523235325002'),
            'O número da apólice não foi impresso'
        );
    }

    /**
     * No layout atual do DAMDFE cada seguro é impresso em duas linhas, a seguradora (CNPJ e nome)
     * e o número da apólice, sem agrupar pelo responsável (o agrupamento foi revertido em 16/09,
     * a19f0aea). Todos os seguros do XML devem sair, inclusive o que não traz infSeg nem nApol
     */
    public function test_seguro_dados_impressos(): void
    {
        $damdfe = new Damdfe(file_get_contents(TEST_FIXTURES . 'xml/mdfe_seguro.xml'));
        $pdf = $damdfe->render();
        /* o fixture traz três seguros: dois completos e um só com o responsável */
        $texto = Utils::textoPdf($pdf);
        $this->assertTrue(
            Utils::pdfContemTexto($pdf, 'Seguradora'),
            'O título do quadro de seguro não foi impresso'
        );
        foreach (['SEGURADORA ALFA', 'SEGURADORA BETA', '2355523235325001', '2355523235325002'] as $dado) {
            $this->assertStringContainsString($dado, $texto, "O dado do seguro {$dado} não foi impresso");
        }
        $this->assertSame(
            3,
            substr_count($texto, 'Número da apólice:'),
            'Cada seguro deve imprimir a linha do número da apólice, mesmo sem nApol'
        );
    }

    /**
     * O segundo disp do fixture não traz o nCompra, que é opcional, para garantir que
     * a ausência do campo não interrompe a impressão. Os demais dados do vale-pedágio
     * devem sair. O valor (vValePed) não é conferido porque o layout atual não o imprime:
     * a coluna "Valor R$" foi revertida em 16/09 (a19f0aea)
     */
    public function test_vale_pedagio_sem_ncompra(): void
    {
        $damdfe = new Damdfe(file_get_contents(TEST_FIXTURES . 'xml/mdfe_vale_pedagio_valor.xml'));
        $pdf = $damdfe->render();
        $texto = Utils::textoPdf($pdf);
        foreach (['Vale Pedágio', '05405941000129', '27563347000107', '9000000001'] as $dado) {
            $this->assertStringContainsString($dado, $texto, "O dado do vale-pedágio {$dado} não foi impresso");
        }
        $this->assertSame(
            2,
            substr_count($texto, '05405941000129'),
            'O responsável pelo pagamento deve sair nos dois vales, inclusive no que não tem nCompra'
        );
    }
    /**
     * Issue #721: na v1.2.0 o modal aquaviário deixou de imprimir o Peso Total,
     * porque o texto e o valor de qCarga só eram escritos para os modais
     * rodoviário, aéreo e ferroviário. O quadro deve sair em todos os modais
     */
    public function test_aquaviario_imprime_peso_total(): void
    {
        $xml = file_get_contents(TEST_FIXTURES . 'xml/mdfe_aquaviario.xml');
        foreach (['P', 'L'] as $orientacao) {
            $damdfe = new Damdfe($xml, $orientacao);
            $pdf = $damdfe->render();
            $this->assertNotEmpty($pdf, 'O DAMDFE aquaviário não foi gerado');
            $texto = Utils::textoPdf($pdf);
            $this->assertStringContainsString(
                'Modal Aquaviário de Carga',
                $texto,
                'O fixture não foi impresso como modal aquaviário'
            );
            $this->assertStringContainsString(
                'Peso Total (Kg)',
                $texto,
                "O Peso Total não foi impresso no modal aquaviário ({$orientacao})"
            );
            $this->assertStringContainsString(
                '12.345,6789',
                $texto,
                "O valor de qCarga não foi impresso no modal aquaviário ({$orientacao})"
            );
        }
    }
}
