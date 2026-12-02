<?php

namespace NFePHP\DA\Tests\MDFe;

use NFePHP\DA\MDFe\Damdfe;
use NFePHP\DA\Tests\Utils;
use PHPUnit\Framework\TestCase;

class DamdfeSeguroValePedagioTest extends TestCase
{
    /**
     * @dataProvider orientacoes
     */
    public function testCombinaSegurosEValePedagioComCpfEValorZero($orientacao): void
    {
        $dom = new \DOMDocument();
        $dom->load(TEST_FIXTURES . 'xml/mdfe_seguro.xml');
        $vales = new \DOMDocument();
        $vales->load(TEST_FIXTURES . 'xml/mdfe_vale_pedagio_valor.xml');
        $valePed = $dom->importNode($vales->getElementsByTagName('valePed')->item(0), true);
        $pagador = $valePed->getElementsByTagName('CNPJPg')->item(0);
        $cpf = $dom->createElementNS($pagador->namespaceURI, 'CPFPg', '12345678901');
        $pagador->parentNode->replaceChild($cpf, $pagador);
        $valePed->getElementsByTagName('vValePed')->item(0)->nodeValue = '0.00';
        $dom->getElementsByTagName('infANTT')->item(0)->appendChild($valePed);
        $damdfe = new Damdfe($dom->saveXML());
        $damdfe->printParameters($orientacao);
        $texto = preg_replace('/\s+/', ' ', Utils::textoPdf($damdfe->render()));

        foreach (['12345678901', '9000000001', '0,00', '1.234,50', 'Valor R$',
            'SEGURADORA ALFA', 'SEGURADORA BETA', '2355523235325001', '2355523235325002'] as $valor) {
            $this->assertStringContainsString($valor, $texto);
        }
        $this->assertSame(1, substr_count($texto, 'Responsável pelo Seguro: Emitente do MDF-e'));
        $this->assertSame(1, substr_count($texto, 'Responsável pelo Seguro: Contratante'));
    }

    public function testSegurosSemSeguradoraNemApoliceNaoReutilizamDados(): void
    {
        $dom = new \DOMDocument();
        $dom->load(TEST_FIXTURES . 'xml/mdfe_seguro.xml');
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('m', 'http://www.portalfiscal.inf.br/mdfe');
        foreach ($xpath->query('//m:seg/m:infSeg | //m:seg/m:nApol') as $node) {
            $node->parentNode->removeChild($node);
        }
        $texto = Utils::textoPdf((new Damdfe($dom->saveXML()))->render());

        $this->assertStringContainsString('Responsável pelo Seguro: Emitente do MDF-e', $texto);
        $this->assertStringContainsString('Responsável pelo Seguro: Contratante', $texto);
        $this->assertStringNotContainsString('SEGURADORA ALFA', $texto);
        $this->assertStringNotContainsString('SEGURADORA BETA', $texto);
        $this->assertStringNotContainsString('2355523235325001', $texto);
        $this->assertStringNotContainsString('2355523235325002', $texto);
    }

    /**
     * Reboques sem RNTRC e vale-pedágio: o quadro do vale-pedágio começa abaixo da última placa de
     * reboque (antes, a altura da coluna de placas era descartada e o título saía por cima das placas).
     * Confere a posição no PDF, não só a presença do texto.
     *
     * @dataProvider orientacoes
     */
    public function testValePedagioComecaAbaixoDasPlacasDosReboques($orientacao): void
    {
        $dom = new \DOMDocument();
        $dom->load(TEST_FIXTURES . 'xml/mdfe_vale_pedagio_valor.xml');
        $tracao = $dom->getElementsByTagName('veicTracao')->item(0);
        $ns = $tracao->namespaceURI;
        foreach (['RBQ1A11', 'RBQ2A22'] as $placa) {
            $reboque = $dom->createElementNS($ns, 'veicReboque');
            foreach (['placa' => $placa, 'tara' => '5000', 'capKG' => '30000', 'tpCar' => '02', 'UF' => 'RS'] as $tag => $valor) {
                $reboque->appendChild($dom->createElementNS($ns, $tag, $valor));
            }
            $tracao->parentNode->insertBefore($reboque, $tracao->nextSibling);
        }
        $damdfe = new Damdfe($dom->saveXML());
        $damdfe->printParameters($orientacao);
        $posicoes = $this->posicoesDosTextos($damdfe->render());

        // Coordenadas do PDF crescem de baixo para cima: "abaixo" é y menor.
        $yPlacas = [];
        $yTitulo = null;
        foreach ($posicoes as $posicao) {
            list($texto, $y) = $posicao;
            if (in_array($texto, ['RBQ1A11', 'RBQ2A22'], true)) {
                $yPlacas[] = $y;
            }
            if (strpos($texto, 'Vale Ped') === 0) {
                $yTitulo = $y;
            }
        }

        $this->assertCount(2, $yPlacas, 'as duas placas de reboque são impressas');
        $this->assertNotNull($yTitulo, 'o título do vale-pedágio é impresso');
        $this->assertLessThan(min($yPlacas) - 5, $yTitulo, 'o vale-pedágio começa abaixo da última placa');
    }

    /**
     * Texto e y de cada "x y Td (texto) Tj" que a FPDF grava nos streams FlateDecode do PDF.
     * Lido direto do PDF: o getDataTm() do smalot não processa esta página (QR Code).
     *
     * @return array<int, array{0: string, 1: float}>
     */
    private function posicoesDosTextos(string $pdf): array
    {
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $streams);
        $posicoes = [];
        foreach ($streams[1] as $stream) {
            $conteudo = @gzuncompress($stream);
            if ($conteudo === false) {
                continue;
            }
            preg_match_all('/[\d.]+ ([\d.]+) Td \((.*?)\) Tj/', $conteudo, $textos, PREG_SET_ORDER);
            foreach ($textos as $texto) {
                $posicoes[] = [$texto[2], (float) $texto[1]];
            }
        }

        return $posicoes;
    }

    public function orientacoes(): array
    {
        return [['P'], ['L']];
    }
}
