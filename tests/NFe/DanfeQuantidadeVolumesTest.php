<?php

namespace NFePHP\DA\Tests\NFe;

use NFePHP\DA\Legacy\Pdf;
use NFePHP\DA\NFe\Danfe;
use NFePHP\DA\NFe\DanfeRtc;
use NFePHP\DA\NFe\DanfeRtcPdf;
use PHPUnit\Framework\TestCase;

class DanfeQuantidadeVolumesTest extends TestCase
{
    public function casos(): array
    {
        $volumes = [
            'qVol 0' => ['<vol><qVol>0</qVol><esp>CAIXA</esp></vol>', '0'],
            'sem vol' => ['', ''],
            'vol sem qVol' => ['<vol><esp>CAIXA</esp><pesoB>10.000</pesoB></vol>', ''],
            'qVol vazio' => ['<vol><qVol></qVol><esp>CAIXA</esp></vol>', ''],
            'qVol 5' => ['<vol><qVol>5</qVol><esp>CAIXA</esp></vol>', '5'],
            'dois volumes' => ['<vol><qVol>2</qVol></vol><vol><qVol>3</qVol></vol>', '5'],
        ];
        $casos = [];
        foreach (['Danfe' => Danfe::class, 'DanfeRtc' => DanfeRtc::class] as $nome => $classe) {
            foreach ($volumes as $caso => [$vol, $esperado]) {
                $casos["$nome, $caso"] = [$classe, $vol, $esperado];
            }
        }
        return $casos;
    }

    /**
     * Issue #651: <qVol>0</qVol> deve imprimir 0 em QUANTIDADE; sem qVol continua em branco.
     *
     * @dataProvider casos
     */
    public function test_quantidade_dos_volumes(string $classe, string $vol, string $esperado): void
    {
        $this->assertSame($esperado, $this->quantidade($classe, $vol));
    }

    /** Valor impresso na caixa QUANTIDADE do quadro de volumes ('' quando fica em branco). */
    private function quantidade(string $classe, string $vol): string
    {
        $xml = preg_replace(
            '#<vol>.*</vol>#s',
            $vol,
            file_get_contents(TEST_FIXTURES . 'xml/nfe.xml')
        );
        $espias = [
            Danfe::class => DanfeEspiaQuantidade::class,
            DanfeRtc::class => DanfeRtcEspiaQuantidade::class,
        ];
        $espia = $espias[$classe];
        $danfe = new $espia($xml);
        $danfe->render();

        $caixas = $danfe->caixas();
        $rotulos = array_keys(array_filter($caixas, function ($c) {
            return $c['texto'] === 'QUANTIDADE';
        }));
        $this->assertNotEmpty($rotulos, 'rótulo QUANTIDADE não encontrado');
        $rotulo = $caixas[end($rotulos)];

        $valor = '';
        foreach (array_slice($caixas, end($rotulos) + 1) as $c) {
            if ($c['x'] === $rotulo['x'] && $c['y'] === $rotulo['y']) {
                $valor = $c['texto'];
            }
        }
        return $valor;
    }
}


/** Anota cada textBox desenhado, sem mudar o desenho. */
trait EspiaQuantidade
{
    public $caixasTextBox = [];

    public function textBox(
        $x,
        $y,
        $w,
        $h,
        $text = '',
        $aFont = ['font' => 'Times', 'size' => 8, 'style' => ''],
        $vAlign = 'T',
        $hAlign = 'L',
        $border = true,
        $link = '',
        $force = true,
        $hmax = 0,
        $vOffSet = 0,
        $fill = false
    ) {
        $this->caixasTextBox[] = ['x' => $x, 'y' => $y, 'texto' => (string) $text];
        return parent::textBox($x, $y, $w, $h, $text, $aFont, $vAlign, $hAlign, $border, $link, $force, $hmax, $vOffSet, $fill);
    }
}

class PdfEspiaQuantidade extends Pdf
{
    use EspiaQuantidade;
}

class DanfeRtcPdfEspiaQuantidade extends DanfeRtcPdf
{
    use EspiaQuantidade;
}

class DanfeEspiaQuantidade extends Danfe
{
    protected function novoPdf()
    {
        return new PdfEspiaQuantidade($this->orientacao, 'mm', $this->papel);
    }

    public function caixas(): array
    {
        return $this->pdf->caixasTextBox;
    }
}

class DanfeRtcEspiaQuantidade extends DanfeRtc
{
    protected function novoPdf()
    {
        return new DanfeRtcPdfEspiaQuantidade($this->orientacao, 'mm', $this->papel);
    }

    public function caixas(): array
    {
        return $this->pdf->caixasTextBox;
    }
}
