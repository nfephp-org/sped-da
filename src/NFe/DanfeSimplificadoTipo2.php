<?php

namespace NFePHP\DA\NFe;

/**
 * DANFE Simplificado Tipo 2 (tpImp=6) — NT 2026.003 v1.00.
 *
 * Documento auxiliar da NF-e modelo 55 para operações tipicamente de NFC-e
 * (Ajuste SINIEF 13/2026 / NT 2026.002). Layout térmico ≥56 mm com as 9
 * divisões oficiais, incluindo Divisão III-A (IBS/CBS/IS) quando presentes
 * no XML e contingência offline (tpEmis=9) com 2ª via "Via do Estabelecimento".
 *
 * Não inventa dados fora do XML (exceto protocolo de autorização quando
 * presente no retorno SEFAZ).
 *
 * @see https://github.com/nfephp-org/sped-da/issues/668
 * @category  Library
 * @package   nfephp-org/sped-da
 * @license   http://www.gnu.org/licenses/lesser.html LGPL v3
 * @link      http://github.com/nfephp-org/sped-da
 */

use Com\Tecnick\Barcode\Barcode;
use DateTime;
use Exception;
use InvalidArgumentException;
use NFePHP\Common\Keys;
use NFePHP\DA\Common\DaCommon;
use NFePHP\DA\Legacy\Dom;
use NFePHP\DA\Legacy\Pdf;

class DanfeSimplificadoTipo2 extends DaCommon
{
    protected $papel;
    protected $paperwidth = 80;
    protected $descPercent = 0.38;
    protected $xml;
    protected $dom;
    protected $logomarca = '';
    protected $formatoChave = "#### #### #### #### #### #### #### #### #### #### ####";
    protected $nfeProc;
    protected $infProt;
    protected $nfe;
    protected $infNFe;
    protected $ide;
    protected $enderDest;
    protected $ICMSTot;
    protected $tpImp;
    protected $imposto;
    protected $emit;
    protected $enderEmit;
    protected $qrCode;
    protected $urlChave;
    protected $det;
    protected $infAdic;
    protected $infCpl;
    protected $infAdFisco;
    protected $textoAdic;
    protected $tpEmis;
    protected $tpAmb;
    protected $pag;
    protected $vTroco;
    protected $itens = [];
    protected $dest;
    protected $pdf;
    protected $margem = 2;
    protected $textoExtra = '';
    protected $flagResume = false;
    protected $hMaxLinha = 5;
    protected $hBoxLinha = 6;
    protected $hLinha = 3;
    protected $via = 'Via do Consumidor';
    protected $offline_double = true;
    protected $canceled = false;
    protected $submessage = null;
    protected $indPres;

    protected $bloco1H = 22.0; // Divisão I — cabeçalho + título
    protected $bloco2H = 10.0; // Divisão VIII (parcial) — mensagem fiscal / contingência
    protected $bloco3H = 0.0;  // Divisão II — itens
    protected $bloco4H = 14.0; // Divisão III — totais
    protected $bloco4aH = 0.0; // Divisão III-A — IBS/CBS/IS
    protected $bloco5H = 0.0;  // Divisão III — pagamentos
    protected $bloco6H = 12.0; // Divisão IV — chave
    protected $bloco7H = 22.0; // Divisões VI + VII — consumidor + identificação
    protected $bloco8H = 30.0; // Divisão V — QR (≥25 mm)
    protected $bloco9H = 4.0;  // Divisão IX — contribuinte
    protected $bloco10H = 5.0; // créditos integrador

    use Traits\TraitBlocoIII;
    use Traits\TraitBlocoV;
    use Traits\TraitBlocoVI;
    use Traits\TraitBlocoVIII;
    use Traits\TraitBlocoIX;
    use Traits\TraitBlocoX;

    /**
     * @param string $xml XML da NF-e (mod=55) com tpImp=6
     * @throws Exception
     */
    public function __construct($xml)
    {
        $this->xml = $xml;
        if (empty($xml)) {
            throw new Exception('Um xml de NF-e deve ser passado ao construtor da classe.');
        }
        $this->loadXml();
    }

    public function setPaperWidth($width = 80)
    {
        if ($width < 56) {
            throw new Exception('Largura insuficiente para a impressão do DANFE Simplificado Tipo 2 (mín. 56 mm).');
        }
        $this->paperwidth = $width;
    }

    public function setMargins($width = 2)
    {
        if ($width > 4 || $width < 0) {
            throw new Exception('As margens devem estar entre 0 e 4 mm.');
        }
        $this->margem = $width;
    }

    public function setFont($font = 'times')
    {
        if (!in_array($font, ['times', 'arial'])) {
            $this->fontePadrao = 'times';
        } else {
            $this->fontePadrao = $font;
        }
    }

    public function setPrintResume($flag = false)
    {
        $this->flagResume = $flag;
    }

    public function setAsCanceled()
    {
        $this->canceled = true;
    }

    /**
     * Identifica a via do estabelecimento (contingência offline — NT 2026.003 §3.1.9).
     */
    public function setViaEstabelecimento()
    {
        $this->via = 'Via do Estabelecimento';
    }

    public function setOffLineDoublePrint($flag = true)
    {
        $this->offline_double = $flag;
    }

    public function setExtraContent($texto)
    {
        $this->textoExtra = $texto;
    }

    /**
     * @param string $logo
     * @return string
     */
    public function render($logo = '')
    {
        $this->monta($logo);
        return $this->pdf->getPdf();
    }

    protected function monta($logo = '')
    {
        if (!empty($logo)) {
            $this->logomarca = $this->adjustImage($logo, true);
        }
        $this->itens = [];
        $tamPapelVert = $this->calculatePaperLength();
        $this->orientacao = 'P';
        $this->papel = [$this->paperwidth, $tamPapelVert];
        $this->logoAlign = 'L';
        $this->pdf = new Pdf($this->orientacao, 'mm', $this->papel);

        $margSup = $this->margem;
        $margEsq = $this->margem;
        $maxW = $this->paperwidth;
        $maxH = $tamPapelVert;
        $this->wPrint = $maxW - ($margEsq * 2);
        $this->hPrint = $maxH - $margSup - $this->margem;
        $this->pdf->aliasNbPages();
        $this->pdf->setMargins($margEsq, $margSup);
        $this->pdf->setDrawColor(0, 0, 0);
        $this->pdf->setFillColor(255, 255, 255);
        $this->pdf->open();
        $this->pdf->addPage($this->orientacao, $this->papel);
        $this->pdf->setLineWidth(0.1);
        $this->pdf->setTextColor(0, 0, 0);

        $this->drawDocument($maxH);

        // 2ª via do estabelecimento em contingência offline sem protocolo
        if (!$this->canceled && (int) $this->tpEmis === 9 && empty($this->infProt) && $this->offline_double) {
            $this->setViaEstabelecimento();
            $this->itens = [];
            $this->calculateHeightItens($this->wPrint * $this->descPercent);
            $this->pdf->addPage($this->orientacao, $this->papel);
            $this->pdf->setLineWidth(0.1);
            $this->pdf->setTextColor(0, 0, 0);
            $this->drawDocument($maxH);
        }
    }

    /**
     * Desenha as 9 divisões do DANFE Simplificado Tipo 2.
     */
    protected function drawDocument($maxH)
    {
        $y = $this->blocoI();          // Divisão I
        $y = $this->blocoII($y);       // Divisão VIII (mensagem fiscal / contingência)
        $y = $this->blocoIII($y);      // Divisão II
        $y = $this->blocoIV($y);       // Divisão III (totais)
        $y = $this->blocoIVA($y);      // Divisão III-A (IBS/CBS/IS)
        $y = $this->blocoV($y);        // Divisão III (pagamentos)
        $y = $this->blocoVI($y);       // Divisão IV
        $y = $this->blocoVII($y);      // Divisões VI + VII
        $y = $this->blocoVIII($y);     // Divisão V (QR ≥25 mm)
        $y = $this->blocoIX($y);       // Divisão IX
        $y = $this->blocoX($y);

        $ymark = $maxH / 4;
        if ((int) $this->tpAmb === 2) {
            $this->pdf->setTextColor(120, 120, 120);
            $texto = "EMITIDA EM AMBIENTE DE HOMOLOGAÇÃO - SEM VALOR FISCAL";
            $aFont = ['font' => $this->fontePadrao, 'size' => 10, 'style' => 'B'];
            $this->pdf->textBox(
                $this->margem,
                $ymark,
                $this->wPrint,
                $maxH / 2,
                $texto,
                $aFont,
                'T',
                'C',
                false,
                '',
                false
            );
            $this->pdf->setTextColor(0, 0, 0);
        }
        if ($this->canceled) {
            $this->pdf->setTextColor(120, 120, 120);
            $aFont = ['font' => $this->fontePadrao, 'size' => 24, 'style' => 'B'];
            $this->pdf->textBox(
                $this->margem,
                $ymark + 6,
                $this->wPrint,
                $maxH / 2,
                'CANCELADA',
                $aFont,
                'T',
                'C',
                false,
                '',
                false
            );
            if (!empty($this->submessage)) {
                $aFont = ['font' => $this->fontePadrao, 'size' => 10, 'style' => 'B'];
                $this->pdf->textBox(
                    $this->margem,
                    $ymark + 16,
                    $this->wPrint,
                    $maxH / 2,
                    $this->submessage,
                    $aFont,
                    'T',
                    'C',
                    false,
                    '',
                    false
                );
            }
            $this->pdf->setTextColor(0, 0, 0);
        }
    }

    /**
     * Divisão I — cabeçalho do emitente + título "DANFE Simplificado Tipo 2".
     */
    protected function blocoI()
    {
        $y = $this->margem;
        $emitRazao = $this->getTagValue($this->emit, 'xNome');
        $emitCnpj = $this->getTagValue($this->emit, 'CNPJ');
        $emitCpf = $this->getTagValue($this->emit, 'CPF');
        $emitIE = $this->getTagValue($this->emit, 'IE');
        if (!empty($emitCnpj)) {
            $docLabel = 'CNPJ: ' . $this->formatField($emitCnpj, '##.###.###/####-##');
        } else {
            $docLabel = 'CPF: ' . $this->formatField($emitCpf, '###.###.###-##');
        }
        $emitLgr = $this->getTagValue($this->enderEmit, 'xLgr');
        $emitNro = $this->getTagValue($this->enderEmit, 'nro');
        $emitCpl = $this->getTagValue($this->enderEmit, 'xCpl');
        $emitBairro = $this->getTagValue($this->enderEmit, 'xBairro');
        $emitMun = $this->getTagValue($this->enderEmit, 'xMun');
        $emitUF = $this->getTagValue($this->enderEmit, 'UF');
        $emitCEP = $this->getTagValue($this->enderEmit, 'CEP');
        $emitFone = $this->getTagValue($this->enderEmit, 'fone');
        if (strlen((string) $emitFone) > 0) {
            if (strlen($emitFone) == 11) {
                $emitFone = $this->formatField($emitFone, '(##)#####-####');
            } else {
                $emitFone = $this->formatField($emitFone, '(##) ####-####');
            }
        }

        $maxHimg = $this->bloco1H - 6;
        if (!empty($this->logomarca)) {
            $logoInfo = getimagesize($this->logomarca);
            $logoWmm = ($logoInfo[0] / 72) * 25.4;
            $logoHmm = ($logoInfo[1] / 72) * 25.4;
            $nImgW = $this->wPrint / 4;
            $nImgH = round($logoHmm * ($nImgW / $logoWmm), 0);
            if ($nImgH > $maxHimg) {
                $nImgH = $maxHimg;
                $nImgW = round($logoWmm * ($nImgH / $logoHmm), 0);
            }
            $this->pdf->image($this->logomarca, $this->margem, $this->margem + 1, $nImgW, $nImgH, 'jpeg');
            $xRs = $nImgW + $this->margem;
            $wRs = $this->wPrint - $nImgW;
            $alignH = 'L';
        } else {
            $xRs = $this->margem;
            $wRs = $this->wPrint;
            $alignH = 'C';
        }

        $aFont = ['font' => $this->fontePadrao, 'size' => 8, 'style' => 'B'];
        $y += $this->pdf->textBox($xRs + 1, $this->margem, $wRs - 1, 4, $emitRazao, $aFont, 'T', $alignH, false, '', true);
        $aFont = ['font' => $this->fontePadrao, 'size' => 7, 'style' => ''];
        $docLine = $docLabel . (!empty($emitIE) ? " IE: {$emitIE}" : '');
        $y += $this->pdf->textBox($xRs + 1, $y, $wRs - 1, 3, $docLine, $aFont, 'T', $alignH, false, '', true);
        $end1 = trim($emitLgr . ', ' . $emitNro . (!empty($emitCpl) ? ' ' . $emitCpl : ''));
        $y += $this->pdf->textBox($xRs + 1, $y, $wRs - 1, 3, $end1, $aFont, 'T', $alignH, false, '', true);
        $end2 = trim($emitBairro . ' - ' . $emitMun . '-' . $emitUF
            . (!empty($emitCEP) ? ' CEP ' . $this->formatField($emitCEP, '#####-###') : '')
            . (!empty($emitFone) ? " Fone: {$emitFone}" : ''));
        $y += $this->pdf->textBox($xRs + 1, $y, $wRs - 1, 3, $end2, $aFont, 'T', $alignH, false, '', true);

        $aFont = ['font' => $this->fontePadrao, 'size' => 9, 'style' => 'B'];
        $y += $this->pdf->textBox(
            $this->margem,
            max($y, $this->margem + ($this->bloco1H - 6)),
            $this->wPrint,
            4,
            'DANFE Simplificado Tipo 2',
            $aFont,
            'T',
            'C',
            false,
            '',
            true
        );

        $this->pdf->dashedHLine($this->margem, $this->bloco1H, $this->wPrint, 0.1, 30);
        return $this->bloco1H;
    }

    /**
     * Divisão VIII (parcial) — mensagens fiscais e contingência abaixo do cabeçalho.
     */
    protected function blocoII($y)
    {
        $hUsed = 0;
        if ((int) $this->tpEmis === 9) {
            $aFont = ['font' => $this->fontePadrao, 'size' => 10, 'style' => 'B'];
            $hUsed += $this->pdf->textBox(
                $this->margem,
                $y,
                $this->wPrint,
                4,
                'EMITIDA EM CONTINGÊNCIA',
                $aFont,
                'T',
                'C',
                false,
                '',
                true
            );
            $aFont = ['font' => $this->fontePadrao, 'size' => 8, 'style' => 'I'];
            $hUsed += $this->pdf->textBox(
                $this->margem,
                $y + $hUsed,
                $this->wPrint,
                3,
                'Pendente de autorização',
                $aFont,
                'T',
                'C',
                false,
                '',
                true
            );
        }
        if (!empty($this->infAdFisco)) {
            $aFont = ['font' => $this->fontePadrao, 'size' => 6, 'style' => ''];
            $hUsed += $this->pdf->textBox(
                $this->margem,
                $y + $hUsed,
                $this->wPrint,
                6,
                $this->infAdFisco,
                $aFont,
                'T',
                'L',
                false,
                '',
                true
            );
        }
        $blockH = max($this->bloco2H, $hUsed + 1);
        $this->pdf->dashedHLine($this->margem, $blockH + $y, $this->wPrint, 0.1, 30);
        return $blockH + $y;
    }

    /**
     * Divisão III — totais (linhas de acréscimo/desconto/valor a pagar só se houver).
     */
    protected function blocoIV($y)
    {
        $qtd = $this->det->length;
        $vProd = (float) $this->getTagValue($this->ICMSTot, 'vProd');
        $vDesc = (float) $this->getTagValue($this->ICMSTot, 'vDesc');
        $vFrete = (float) $this->getTagValue($this->ICMSTot, 'vFrete');
        $vSeg = (float) $this->getTagValue($this->ICMSTot, 'vSeg');
        $vOutro = (float) $this->getTagValue($this->ICMSTot, 'vOutro');
        $vNF = (float) $this->getTagValue($this->ICMSTot, 'vNF');
        $hasAdj = ($vDesc + $vFrete + $vSeg + $vOutro) > 0.0;

        $aFont = ['font' => $this->fontePadrao, 'size' => 8, 'style' => ''];
        $yy = $y;
        $yy += $this->printAmountRow($yy, $aFont, 'Qtde. Total de Itens', (string) $qtd, false);
        $yy += $this->printAmountRow($yy, $aFont, 'Valor Total R$', number_format($vProd, 2, ',', '.'), false);

        if ($hasAdj) {
            if ($vFrete > 0) {
                $yy += $this->printAmountRow($yy, $aFont, 'Frete R$', number_format($vFrete, 2, ',', '.'), false);
            }
            if ($vSeg > 0) {
                $yy += $this->printAmountRow($yy, $aFont, 'Seguro R$', number_format($vSeg, 2, ',', '.'), false);
            }
            if ($vOutro > 0) {
                $yy += $this->printAmountRow($yy, $aFont, 'Outras despesas R$', number_format($vOutro, 2, ',', '.'), false);
            }
            if ($vDesc > 0) {
                $yy += $this->printAmountRow($yy, $aFont, 'Desconto R$', number_format($vDesc, 2, ',', '.'), false);
            }
            $fsize = $this->paperwidth < 70 ? 8 : 10;
            $aBold = ['font' => $this->fontePadrao, 'size' => $fsize, 'style' => 'B'];
            $yy += $this->printAmountRow($yy, $aBold, 'Valor a Pagar R$', number_format($vNF, 2, ',', '.'), false);
        }

        $this->bloco4H = max(6.0, $yy - $y + 1);
        $this->pdf->dashedHLine($this->margem, $this->bloco4H + $y, $this->wPrint, 0.1, 30);
        return $this->bloco4H + $y;
    }

    /**
     * Divisão III-A — IBS / CBS / IS (somente se existirem no XML e valor > 0).
     */
    protected function blocoIVA($y)
    {
        $vCBS = null;
        $vIBS = null;
        $vIS = null;

        $ibsTot = $this->dom->getElementsByTagName('IBSCBSTot')->item(0);
        if ($ibsTot !== null) {
            $vIBS = $this->amountOrNull($this->getTagValue($ibsTot, 'vIBS'));
            $gCbs = $ibsTot->getElementsByTagName('gCBS')->item(0);
            if ($gCbs !== null) {
                $vCBS = $this->amountOrNull($this->getTagValue($gCbs, 'vCBS'));
            }
            if ($vCBS === null) {
                $vCBS = $this->amountOrNull($this->getTagValue($ibsTot, 'vCBS'));
            }
        }
        $isTot = $this->dom->getElementsByTagName('ISTot')->item(0);
        if ($isTot !== null) {
            $vIS = $this->amountOrNull($this->getTagValue($isTot, 'vIS'));
        }

        if ($vCBS === null && $vIBS === null && $vIS === null) {
            $this->bloco4aH = 0;
            return $y;
        }

        $aFont = ['font' => $this->fontePadrao, 'size' => 8, 'style' => ''];
        $yy = $y;
        if ($vCBS !== null) {
            $yy += $this->printAmountRow($yy, $aFont, '(+) CBS R$', number_format($vCBS, 2, ',', '.'), false);
        }
        if ($vIBS !== null) {
            $yy += $this->printAmountRow($yy, $aFont, '(+) IBS R$', number_format($vIBS, 2, ',', '.'), false);
        }
        if ($vIS !== null) {
            $yy += $this->printAmountRow($yy, $aFont, '(+) IS R$', number_format($vIS, 2, ',', '.'), false);
        }
        $this->bloco4aH = max(3.0, $yy - $y + 1);
        $this->pdf->dashedHLine($this->margem, $this->bloco4aH + $y, $this->wPrint, 0.1, 30);
        return $this->bloco4aH + $y;
    }

    /**
     * Divisões VI (consumidor) + VII (identificação NF-e / protocolo).
     */
    protected function blocoVII($y)
    {
        $nome = $this->getTagValue($this->dest, 'xNome');
        $cnpj = $this->getTagValue($this->dest, 'CNPJ');
        $cpf = $this->getTagValue($this->dest, 'CPF');
        $rua = $this->getTagValue($this->enderDest, 'xLgr');
        $numero = $this->getTagValue($this->enderDest, 'nro');
        $complemento = $this->getTagValue($this->enderDest, 'xCpl');
        $bairro = $this->getTagValue($this->enderDest, 'xBairro');
        $mun = $this->getTagValue($this->enderDest, 'xMun');
        $uf = $this->getTagValue($this->enderDest, 'UF');

        if (!empty($cnpj)) {
            $texto = 'CONSUMIDOR CNPJ: ' . $this->formatField($cnpj, '##.###.###/####-##');
        } elseif (!empty($cpf)) {
            $texto = 'CONSUMIDOR CPF: ' . $this->formatField($cpf, '###.###.###-##');
        } else {
            $texto = 'CONSUMIDOR NÃO IDENTIFICADO';
        }
        if (!empty($nome)) {
            $texto .= "\n{$nome}";
        }
        // Operação não presencial (indPres=4): nome e endereço de entrega obrigatórios (NT)
        if (!empty($rua) || (int) $this->indPres === 4) {
            $texto .= "\n" . trim("{$rua}, {$numero} {$complemento} {$bairro} {$mun}-{$uf}");
        }
        if ($this->nfeProc && $this->getTagValue($this->nfeProc, 'xMsg')) {
            $texto .= "\n" . $this->getTagValue($this->nfeProc, 'xMsg');
        }

        $aFont = ['font' => $this->fontePadrao, 'size' => 7, 'style' => ''];
        $y1 = $this->pdf->textBox(
            $this->margem,
            $y,
            $this->wPrint,
            10,
            $texto,
            $aFont,
            'T',
            'C',
            false,
            '',
            false
        );

        $num = str_pad($this->getTagValue($this->ide, 'nNF'), 9, '0', STR_PAD_LEFT);
        $serie = str_pad($this->getTagValue($this->ide, 'serie'), 3, '0', STR_PAD_LEFT);
        $data = (new DateTime($this->getTagValue($this->ide, 'dhEmi')))->format('d/m/Y H:i:s');
        $aFont = ['font' => $this->fontePadrao, 'size' => 8, 'style' => 'B'];
        $y2 = $this->pdf->textBox(
            $this->margem,
            $y + $y1,
            $this->wPrint,
            4,
            "NF-e n. {$num} Série {$serie} {$data}",
            $aFont,
            'T',
            'C',
            false,
            '',
            true
        );

        $y3 = 0.0;
        $y3 += $this->pdf->textBox(
            $this->margem,
            $y + $y1 + $y2,
            $this->wPrint,
            3,
            $this->via,
            $aFont,
            'T',
            'C',
            false,
            '',
            true
        );

        $protocolo = '';
        $dhRecbto = '';
        if (!empty($this->infProt) && (int) $this->tpEmis !== 9) {
            $protocolo = $this->getTagValue($this->infProt, 'nProt');
            $dhRecbto = (new DateTime($this->getTagValue($this->infProt, 'dhRecbto')))->format('d/m/Y H:i:s');
            $y3 += $this->pdf->textBox(
                $this->margem,
                $y + $y1 + $y2 + $y3,
                $this->wPrint,
                4,
                "Protocolo de autorização: {$protocolo} {$dhRecbto}",
                ['font' => $this->fontePadrao, 'size' => 7, 'style' => ''],
                'T',
                'C',
                false,
                '',
                true
            );
        }

        if ((int) $this->tpEmis === 9) {
            $aFont = ['font' => $this->fontePadrao, 'size' => 9, 'style' => 'B'];
            $y3 += $this->pdf->textBox(
                $this->margem,
                $y + $y1 + $y2 + $y3,
                $this->wPrint,
                4,
                'EMITIDA EM CONTINGÊNCIA',
                $aFont,
                'T',
                'C',
                false,
                '',
                true
            );
            $aFont = ['font' => $this->fontePadrao, 'size' => 7, 'style' => 'I'];
            $y3 += $this->pdf->textBox(
                $this->margem,
                $y + $y1 + $y2 + $y3,
                $this->wPrint,
                3,
                'Pendente de autorização',
                $aFont,
                'T',
                'C',
                false,
                '',
                true
            );
        }

        $this->bloco7H = max(18.0, $y1 + $y2 + $y3 + 1);
        $this->pdf->dashedHLine($this->margem, $this->bloco7H + $y, $this->wPrint, 0.1, 30);
        return $this->bloco7H + $y;
    }

    /**
     * QR Code centralizado com tamanho mínimo 25×25 mm (NT 2026.003 §3.4).
     * Sobrescreve TraitBlocoVIII para garantir a quiet zone mínima.
     */
    protected function blocoVIII($y)
    {
        $y += 1;
        if (empty($this->qrCode)) {
            $aFont = ['font' => $this->fontePadrao, 'size' => 7, 'style' => 'I'];
            $this->pdf->textBox(
                $this->margem,
                $y,
                $this->wPrint,
                6,
                'QR Code não informado no XML (infNFeSupl/qrCode).',
                $aFont,
                'T',
                'C',
                false,
                '',
                false
            );
            $this->bloco8H = 8;
            return $this->bloco8H + $y;
        }

        $barcode = new Barcode();
        $bobj = $barcode->getBarcodeObj(
            'QRCODE,M',
            $this->qrCode,
            -4,
            -4,
            'black',
            [-2, -2, -2, -2]
        )->setBackgroundColor('white');
        $qrcode = $bobj->getPngData();
        // 25 mm mínimo de conteúdo + margem segura
        $wQr = max(25.0, min(50.0, $this->wPrint * 0.55));
        $hQr = $wQr;
        $xQr = ($this->wPrint / 2) - ($wQr / 2) + $this->margem;
        $pic = 'data://text/plain;base64,' . base64_encode($qrcode);
        $this->pdf->image($pic, $xQr, $y, $wQr, $hQr, 'PNG');
        $this->bloco8H = $hQr + 2;
        return $this->bloco8H + $y;
    }

    private function printAmountRow($y, array $aFont, $label, $value, $drawBox = false)
    {
        $this->pdf->textBox($this->margem, $y, $this->wPrint / 2, 3, $label, $aFont, 'T', 'L', $drawBox, '', false);
        return (float) $this->pdf->textBox(
            $this->margem + $this->wPrint / 2,
            $y,
            $this->wPrint / 2,
            3,
            $value,
            $aFont,
            'T',
            'R',
            false,
            '',
            false
        );
    }

    private function amountOrNull($raw)
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        $normalized = str_replace(',', '.', trim((string) $raw));
        if (!is_numeric($normalized)) {
            return null;
        }
        $value = (float) $normalized;
        return $value > 0.0 ? $value : null;
    }

    private function calculatePaperLength()
    {
        $wprint = $this->paperwidth - (2 * $this->margem);
        $this->bloco3H = $this->calculateHeightItens($wprint * $this->descPercent);
        $this->bloco5H = $this->calculateHeightPag();
        $this->bloco9H = $this->calculateHeighBlokIX();
        $this->bloco4aH = $this->estimateBlocoIvaHeight();

        return $this->bloco1H
            + $this->bloco2H
            + $this->bloco3H
            + $this->bloco4H
            + $this->bloco4aH
            + $this->bloco5H
            + $this->bloco6H
            + $this->bloco7H
            + $this->bloco8H
            + $this->bloco9H
            + $this->bloco10H
            + 6;
    }

    private function estimateBlocoIvaHeight()
    {
        $lines = 0;
        $ibsTot = $this->dom->getElementsByTagName('IBSCBSTot')->item(0);
        if ($ibsTot !== null) {
            if ($this->amountOrNull($this->getTagValue($ibsTot, 'vIBS')) !== null) {
                $lines++;
            }
            $gCbs = $ibsTot->getElementsByTagName('gCBS')->item(0);
            $vCbs = $gCbs !== null
                ? $this->amountOrNull($this->getTagValue($gCbs, 'vCBS'))
                : $this->amountOrNull($this->getTagValue($ibsTot, 'vCBS'));
            if ($vCbs !== null) {
                $lines++;
            }
        }
        $isTot = $this->dom->getElementsByTagName('ISTot')->item(0);
        if ($isTot !== null && $this->amountOrNull($this->getTagValue($isTot, 'vIS')) !== null) {
            $lines++;
        }
        return $lines > 0 ? ($lines * 3.2) + 1 : 0;
    }

    /**
     * @throws InvalidArgumentException
     */
    private function loadXml()
    {
        $this->dom = new Dom();
        $this->dom->loadXML($this->xml);
        $this->ide = $this->dom->getElementsByTagName('ide')->item(0);
        if ($this->ide === null) {
            throw new InvalidArgumentException('XML inválido: tag ide ausente.');
        }
        $mod = $this->getTagValue($this->ide, 'mod');
        if ($mod != '55') {
            throw new Exception('O xml do DANFE Simplificado Tipo 2 deve ser uma NF-e modelo 55.');
        }
        $this->tpImp = (int) $this->getTagValue($this->ide, 'tpImp');
        // Aceita XML com tpImp≠6 para prévia/override visual (mesmo padrão do seletor ERP),
        // mas o leiaute é o Tipo 2.
        $this->tpAmb = $this->getTagValue($this->ide, 'tpAmb');
        $this->tpEmis = $this->getTagValue($this->ide, 'tpEmis');
        $this->indPres = $this->getTagValue($this->ide, 'indPres');
        $this->nfeProc = $this->dom->getElementsByTagName('nfeProc')->item(0) ?? null;
        $this->infProt = $this->dom->getElementsByTagName('infProt')->item(0) ?? null;
        $this->nfe = $this->dom->getElementsByTagName('NFe')->item(0);
        $this->infNFe = $this->dom->getElementsByTagName('infNFe')->item(0);
        $this->emit = $this->dom->getElementsByTagName('emit')->item(0);
        $this->enderEmit = $this->dom->getElementsByTagName('enderEmit')->item(0);
        $this->det = $this->dom->getElementsByTagName('det');
        $this->dest = $this->dom->getElementsByTagName('dest')->item(0);
        $this->enderDest = $this->dom->getElementsByTagName('enderDest')->item(0);
        $this->imposto = $this->dom->getElementsByTagName('imposto')->item(0);
        $this->ICMSTot = $this->dom->getElementsByTagName('ICMSTot')->item(0);
        $this->infAdic = $this->dom->getElementsByTagName('infAdic')->item(0);
        $this->infCpl = '';
        $this->infAdFisco = '';
        if (!empty($this->infAdic)) {
            if (!empty($this->infAdic->getElementsByTagName('infCpl')->item(0))) {
                $this->infCpl = $this->infAdic->getElementsByTagName('infCpl')->item(0)->nodeValue;
            }
            if (!empty($this->infAdic->getElementsByTagName('infAdFisco')->item(0))) {
                $this->infAdFisco = $this->infAdic->getElementsByTagName('infAdFisco')->item(0)->nodeValue;
            }
        }
        if ($this->infNFe->getAttribute('versao') == '4.00') {
            $this->pag = $this->dom->getElementsByTagName('detPag');
            $tagPag = $this->dom->getElementsByTagName('pag')->item(0);
            $this->vTroco = $this->getTagValue($tagPag, 'vTroco');
        } else {
            $this->pag = $this->dom->getElementsByTagName('pag');
        }
        $this->qrCode = !empty($this->dom->getElementsByTagName('qrCode')->item(0)->nodeValue)
            ? $this->dom->getElementsByTagName('qrCode')->item(0)->nodeValue : null;
        $this->urlChave = !empty($this->dom->getElementsByTagName('urlChave')->item(0)->nodeValue)
            ? $this->dom->getElementsByTagName('urlChave')->item(0)->nodeValue : null;

        if (!empty($this->infProt)) {
            $cStat = (int) $this->getTagValue($this->infProt, 'cStat');
            // 100/150 autorizados; 120 = autorizado com alerta (NT 2026.002)
            if (!in_array($cStat, [100, 150, 120], true)) {
                $this->canceled = true;
            }
            if (!empty($this->nfeProc) && !empty($retEvento = $this->nfeProc->getElementsByTagName('retEvento')->item(0))) {
                $infEvento = $retEvento->getElementsByTagName('infEvento')->item(0);
                $cStatEv = $this->getTagValue($infEvento, 'cStat');
                $tpEvento = $this->getTagValue($infEvento, 'tpEvento');
                $dhEvento = date(
                    'd/m/Y H:i:s',
                    $this->toTimestamp($this->getTagValue($infEvento, 'dhRegEvento'))
                );
                $nProt = $this->getTagValue($infEvento, 'nProt');
                if (($tpEvento == '110111' || $tpEvento == '110112')
                    && in_array($cStatEv, ['101', '151', '135', '155'], true)
                ) {
                    $this->canceled = true;
                    $this->submessage = "Data: {$dhEvento}\nProtocolo: {$nProt}";
                }
            }
        }
    }
}
