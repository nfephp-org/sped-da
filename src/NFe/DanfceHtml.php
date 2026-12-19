<?php

namespace NFePHP\DA\NFe;

use Com\Tecnick\Barcode\Barcode;
use DateTime;
use InvalidArgumentException;

/**
 * Adaptador HTML do DANFE NFC-e. Reutiliza o XML e as configurações de Danfce.
 * Não converte PDF nem altera o renderizador PDF existente.
 *
 * @package nfephp-org/sped-da
 * @license http://www.gnu.org/licenses/lesser.html LGPL v3
 */
class DanfceHtml extends Danfce
{
    /**
     * Documento HTML completo, com estilos locais e imagens embutidas.
     *
     * @param string $logo Caminho ou data://text/plain;base64, como em Danfce.
     * @return string
     */
    public function render($logo = '')
    {
        if ($this->dom->doctype !== null) {
            throw new InvalidArgumentException('DTD não permitido na renderização HTML da NFC-e.');
        }
        $qr = $this->qrImage();
        $image = $this->adjustImage($logo, true);
        $image = $image ? str_replace('data://text/plain;', 'data:image/jpeg;', $image) : '';
        $copies = $this->renderCopy($this->via, $image, $qr);
        if (!$this->canceled && $this->tpEmis == 9 && !$this->infProt && $this->offline_double) {
            $copies .= $this->renderCopy('Via Estabelecimento', $image, $qr);
        }
        $width = (float) $this->paperwidth;
        $margin = (float) $this->margem;
        $font = in_array($this->fontePadrao, ['arial', 'helvetica']) ? 'Arial, sans-serif' : 'Times New Roman, serif';

        return '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>DANFE NFC-e</title><style>' . $this->styles()
            . '.danfce-html{width:' . $width . 'mm;padding:' . $margin . 'mm;font-family:' . $font . ';}'
            . '@page{size:' . $width . 'mm auto;margin:0;}'
            . '</style></head><body style="margin:0">' . $copies . '</body></html>';
    }

    /** @return string */
    private function styles()
    {
        return <<<'CSS'
.danfce-html{box-sizing:border-box;color:#000;background:#fff;font-size:8pt;line-height:1.3;overflow-wrap:anywhere;}
.danfce-html .section{padding:2mm 0;border-bottom:1px dashed #000;}
.danfce-html .center{text-align:center;}
.danfce-html .message{white-space:pre-wrap;}
.danfce-html .warning{font-size:10pt;font-weight:bold;text-align:center;}
.danfce-html table{width:100%;border-collapse:collapse;table-layout:fixed;font:inherit;}
.danfce-html td,.danfce-html th{padding:.5mm 0;text-align:left;vertical-align:top;}
.danfce-html .right{text-align:right;}
.danfce-html tr,.danfce-html .qr{break-inside:avoid;page-break-inside:avoid;}
.danfce-html a{color:inherit;text-decoration:none;}
.danfce-html .qr img{display:block;width:40mm;height:40mm;padding:5mm;box-sizing:content-box;margin:auto;}
.danfce-html .logo{display:block;max-width:20mm;max-height:15mm;margin:0 auto 1mm;}
.danfce-html + .danfce-html{break-before:page;page-break-before:always;}
CSS;
    }

    /** @return string */
    private function renderCopy($via, $logo, $qr)
    {
        $html = '<article class="danfce-html" aria-label="DANFE NFC-e">';
        if ($this->canceled) {
            $html .= '<div class="section warning">NFC-e CANCELADA</div>';
            if ($this->submessage) {
                $html .= '<div class="message center">' . $this->escape($this->submessage) . '</div>';
            }
        }
        $html .= $this->headerHtml($logo);
        $html .= '<div class="section center">Documento Auxiliar da Nota Fiscal de Consumidor Eletrônica'
            . '<br>Não permite aproveitamento de crédito de ICMS' . $this->contingencyHtml() . '</div>';
        if (!$this->flagResume) {
            $html .= $this->itemsHtml();
        }
        $html .= $this->totalsHtml();
        $html .= $this->consultationHtml();
        $html .= $this->consumerHtml($via);
        $html .= '<div class="section center qr"><a href="' . $this->escape($this->qrCode) . '">'
            . '<img src="' . $qr . '" alt="QR Code de consulta da NFC-e"></a></div>';
        $html .= $this->messagesHtml();
        if ($this->textoExtra !== '') {
            $html .= '<div class="message">' . $this->escape($this->textoExtra) . '</div>';
        }
        if ($this->creditos !== null && $this->creditos !== '') {
            $html .= '<div class="right">' . $this->escape($this->creditos) . '</div>';
        }

        return $html . '</article>';
    }

    /** @return string */
    private function headerHtml($logo)
    {
        $cnpj = $this->getTagValue($this->emit, 'CNPJ');
        $document = $cnpj ?: $this->getTagValue($this->emit, 'CPF');
        $html = '<header class="section center">';
        if ($logo) {
            $html .= '<img class="logo" src="' . $this->escape($logo) . '" alt="Logomarca">';
        }
        $html .= '<strong>' . $this->text($this->emit, 'xNome') . '</strong><br>'
            . ($cnpj ? 'CNPJ: ' : 'CPF: ') . $this->escape($this->document($document));
        $ie = $this->getTagValue($this->emit, 'IE');
        if ($ie !== '') {
            $html .= ' IE: ' . $this->escape($ie);
        }
        $html .= '<br>' . $this->escape($this->address($this->enderEmit));
        if ($this->getTagValue($this->enderEmit, 'fone') !== '') {
            $html .= '<br>Fone: ' . $this->text($this->enderEmit, 'fone');
        }

        return $html . '</header>';
    }

    /** @return string */
    private function itemsHtml()
    {
        $html = '<div class="section"><table aria-label="Produtos"><thead><tr>'
            . '<th style="width:24%">Código</th><th>Descrição</th>'
            . '<th class="right" style="width:24%">Total R$</th></tr></thead><tbody>';
        foreach ($this->det as $item) {
            $product = $item->getElementsByTagName('prod')->item(0);
            $price = $this->getTagValue($product, 'vUnCom');
            $fraction = explode('.', $price);
            $decimals = isset($fraction[1]) ? max(2, strlen(rtrim($fraction[1], '0'))) : 2;
            $html .= '<tr><td>' . $this->text($product, 'cProd') . '</td><td>'
                . $this->text($product, 'xProd') . '</td><td class="right">'
                . $this->number($this->getTagValue($product, 'vProd')) . '</td></tr>'
                . '<tr><td colspan="3">Qtde: ' . $this->number($this->getTagValue($product, 'qCom'), 4)
                . ' ' . $this->text($product, 'uCom') . ' × Valor unit. R$ ' . $this->number($price, $decimals);
            $adjustments = ['vFrete' => 'Frete', 'vSeg' => 'Seguro', 'vDesc' => 'Desconto',
                'vOutro' => 'Outras despesas'];
            foreach ($adjustments as $tag => $label) {
                $value = $this->getTagValue($product, $tag);
                if ((float) $value != 0) {
                    $html .= '<br>' . $label . ' R$ ' . $this->number($value);
                }
            }
            if ($this->getTagValue($item, 'infAdProd') !== '') {
                $html .= '<div class="message">' . $this->text($item, 'infAdProd') . '</div>';
            }
            $html .= '</td></tr>';
        }

        return $html . '</tbody></table></div>';
    }

    /** @return string */
    private function totalsHtml()
    {
        $html = '<div class="section"><table aria-label="Totais e pagamentos">'
            . $this->row('Qtde. total de itens', $this->det->length)
            . $this->row('Valor Total R$', $this->number($this->getTagValue($this->ICMSTot, 'vProd')));
        $adjustments = ['vFrete' => 'Frete', 'vSeg' => 'Seguro', 'vOutro' => 'Outras despesas',
            'vDesc' => 'Desconto'];
        foreach ($adjustments as $tag => $label) {
            $value = $this->getTagValue($this->ICMSTot, $tag);
            if ((float) $value != 0) {
                $html .= $this->row($label . ' R$', $this->number($value));
            }
        }
        $total = $this->infNFe->getElementsByTagName('total')->item(0);
        $amount = $this->getTagValue($total, 'vNFTot');
        if ($amount === '') {
            $amount = $this->getTagValue($this->ICMSTot, 'vNF');
        }
        $html .= $this->row('Valor a Pagar R$', $this->number($amount))
            . '<tr><th>FORMA PAGAMENTO</th><th class="right">VALOR PAGO R$</th></tr>';
        foreach ($this->pag as $payment) {
            $type = (int) $this->getTagValue($payment, 'tPag');
            $known = [1, 2, 3, 4, 5, 10, 11, 12, 13, 15, 16, 17, 18, 19, 90, 99];
            $label = in_array($type, $known) ? $this->pagType($type) : 'Pagamento ' . $type;
            $description = $this->getTagValue($payment, 'xPag');
            if ($description !== '') {
                $label .= ' - ' . $description;
            }
            $html .= $this->row($label, $this->number($this->getTagValue($payment, 'vPag')));
        }
        $html .= $this->row('Troco R$', $this->number($this->vTroco));

        return $html . '</table></div>';
    }

    /** @return string */
    private function consultationHtml()
    {
        $key = str_replace('NFe', '', $this->infNFe->getAttribute('Id'));
        $url = $this->urlChave;
        if (strpos($url, 'www.') === 0) {
            $url = 'https://' . $url;
        }
        $html = '<div class="section center">Consulte pela Chave de Acesso em:<br>';
        if ($this->isHttpUrl($url)) {
            $html .= '<a href="' . $this->escape($url) . '">' . $this->escape($this->urlChave) . '</a>';
        } else {
            $html .= $this->escape($this->urlChave);
        }

        return $html . '<br>' . $this->escape(implode(' ', str_split($key, 4))) . '</div>';
    }

    /** @return string */
    private function consumerHtml($via)
    {
        $html = '<div class="section center">';
        $identified = false;
        foreach (['CNPJ' => 'CNPJ', 'CPF' => 'CPF', 'idEstrangeiro' => 'Id. Estrangeiro'] as $tag => $label) {
            $value = $this->getTagValue($this->dest, $tag);
            if ($value !== '') {
                $html .= 'CONSUMIDOR ' . $label . ': ' . $this->escape($this->document($value));
                $identified = true;
                break;
            }
        }
        if (!$identified) {
            $html .= 'CONSUMIDOR NÃO IDENTIFICADO';
        }
        $name = $this->getTagValue($this->dest, 'xNome');
        if ($name !== '') {
            $html .= '<br>' . $this->escape($name);
        }
        $delivery = $this->infNFe->getElementsByTagName('entrega')->item(0);
        $address = $this->address($delivery ?: $this->enderDest);
        if ($address !== '') {
            $html .= '<br>' . $this->escape($address);
        }
        $html .= '<br>NFC-e nº ' . $this->text($this->ide, 'nNF') . ' Série ' . $this->text($this->ide, 'serie')
            . '<br>Emissão: ' . $this->escape($this->date($this->getTagValue($this->ide, 'dhEmi')))
            . '<br>' . $this->escape($via) . $this->contingencyHtml();
        if ($this->infProt) {
            $receivedAt = $this->date($this->getTagValue($this->infProt, 'dhRecbto'));
            $html .= '<br>Protocolo de autorização: ' . $this->text($this->infProt, 'nProt')
                . '<br>Data de autorização: ' . $this->escape($receivedAt);
        }

        return $html . '</div>';
    }

    /** @return string */
    private function contingencyHtml()
    {
        if ($this->tpEmis == 9) {
            return '<div class="warning">EMITIDA EM CONTINGÊNCIA'
                . (!$this->infProt ? '<br>Pendente de autorização' : '') . '</div>';
        }
        if ($this->tpEmis == 4) {
            $html = '<div class="warning">DANFE-NFC-e Impresso em contingência - EPEC</div>'
                . '<div>Regularmente recebido pela administração tributária autorizadora</div>';
            $enteredAt = $this->getTagValue($this->ide, 'dhCont');
            if ($enteredAt !== '') {
                $html .= '<div>Data de entrada em contingência: ' . $this->escape($this->date($enteredAt)) . '</div>';
            }

            return $html;
        }

        return '';
    }

    /** @return string */
    private function messagesHtml()
    {
        $html = '<div class="section">';
        if ($this->tpAmb == 2) {
            $html .= '<div class="warning">EMITIDA EM AMBIENTE DE HOMOLOGAÇÃO – SEM VALOR FISCAL</div>';
        }
        foreach ([[$this->infAdic, 'infAdFisco'], [$this->infProt, 'xMsg']] as $field) {
            $value = $this->getTagValue($field[0], $field[1]);
            if ($value !== '') {
                $html .= '<div class="message">' . $this->escape($value) . '</div>';
            }
        }
        $html .= '</div><div class="section">';
        $tax = $this->getTagValue($this->ICMSTot, 'vTotTrib');
        if ($tax !== '') {
            $html .= 'Tributos totais incidentes (Lei Federal 12.741/2012): R$ ' . $this->number($tax);
        }
        $html .= '<div class="message">' . $this->escape($this->infCpl) . '</div>';

        return $html . '</div>';
    }

    /** @return string */
    private function qrImage()
    {
        if (!$this->isHttpUrl($this->qrCode)) {
            throw new InvalidArgumentException('URL do QR Code da NFC-e ausente ou inválida.');
        }
        $barcode = new Barcode();
        $code = $barcode->getBarcodeObj('QRCODE,M', $this->qrCode, -4, -4, 'black', [4, 4, 4, 4]);
        $png = $code->setBackgroundColor('white')->getPngData();

        return 'data:image/png;base64,' . base64_encode($png);
    }

    /** @return bool */
    private function isHttpUrl($url)
    {
        return in_array(strtolower((string) parse_url((string) $url, PHP_URL_SCHEME)), ['http', 'https'], true)
            && (bool) parse_url((string) $url, PHP_URL_HOST);
    }

    /** @return string */
    private function row($label, $value)
    {
        return '<tr><td>' . $this->escape($label) . '</td><td class="right">' . $this->escape($value) . '</td></tr>';
    }

    /** @return string */
    private function text($node, $tag)
    {
        return $this->escape($this->getTagValue($node, $tag));
    }

    /** @return string */
    private function escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @return string */
    private function number($value, $decimals = 2)
    {
        return number_format((float) $value, $decimals, ',', '.');
    }

    /** @return string */
    private function date($value)
    {
        return $value !== '' ? (new DateTime($value))->format('d/m/Y H:i:s P') : '';
    }

    /** @return string */
    private function address($node)
    {
        $values = [];
        foreach (['xLgr', 'nro', 'xCpl', 'xBairro', 'xMun', 'UF', 'CEP'] as $tag) {
            $value = $this->getTagValue($node, $tag);
            if ($value !== '') {
                $values[] = $value;
            }
        }

        return implode(', ', $values);
    }

    /** @return string */
    private function document($value)
    {
        if (preg_match('/^\d{14}$/', $value)) {
            return preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', $value);
        }
        if (preg_match('/^\d{11}$/', $value)) {
            return preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $value);
        }

        return $value;
    }
}
