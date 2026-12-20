<?php

namespace NFePHP\DA\Tests\NFe;

use NFePHP\DA\NFe\Daevento;
use NFePHP\DA\Tests\Utils;
use PHPUnit\Framework\TestCase;

class DaeventoTest extends TestCase
{
    private const DADOS_EMITENTE = [
        'razao' => 'QQ Comercio e Ind. Ltda',
        'logradouro' => 'Rua vinte e um de março',
        'numero' => '200',
        'complemento' => 'sobreloja',
        'bairro' => 'Nova Onda',
        'CEP' => '99999-999',
        'municipio' => 'Onda',
        'UF' => 'MG',
        'telefone' => '33333-3333',
        'email' => 'qq@gmail.com'
    ];

    /**
     * Issue #496: sem CNPJ/CPF do destinatário no retEvento, o texto "De acordo com..."
     * era impresso de novo no lugar do destinatário
     */
    public function test_evento_sem_destinatario_nao_repete_texto_legal(): void
    {
        $xml = str_replace('<CNPJDest>10142785000190</CNPJDest>', '', $this->xmlCce());
        $this->assertStringNotContainsString('Dest>', $xml);

        $texto = $this->texto($xml);

        $this->assertSame(1, substr_count($texto, 'De acordo com as determinações legais vigentes'));
        $this->assertStringNotContainsString('do Destinatário', $texto);
    }

    public function test_evento_com_cnpj_do_destinatario_imprime_cnpj(): void
    {
        $texto = $this->texto($this->xmlCce());

        $this->assertSame(1, substr_count($texto, 'De acordo com as determinações legais vigentes'));
        $this->assertStringContainsString('CNPJ do Destinatário: 10.142.785/0001-90', $texto);
    }

    public function test_evento_com_cpf_do_destinatario_imprime_cpf(): void
    {
        $xml = str_replace(
            '<CNPJDest>10142785000190</CNPJDest>',
            '<CPFDest>12345678909</CPFDest>',
            $this->xmlCce()
        );

        $texto = $this->texto($xml);

        $this->assertSame(1, substr_count($texto, 'De acordo com as determinações legais vigentes'));
        $this->assertStringContainsString('CPF do Destinatário: 123.456.789-09', $texto);
    }

    private function xmlCce(): string
    {
        return file_get_contents(TEST_FIXTURES . 'xml/nfe_cce.xml');
    }

    private function texto(string $xml): string
    {
        $pdf = (new Daevento($xml, self::DADOS_EMITENTE))->render();

        return preg_replace('/\s+/', ' ', Utils::textoPdf($pdf));
    }
}
