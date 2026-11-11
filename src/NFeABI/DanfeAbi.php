<?php

namespace NFePHP\DA\NFeABI;

/**
 * Classe para a impressão em PDF do Documento Auxiliar da Nota Fiscal Eletrônica
 * de Alienação de Bens Imóveis (DANFE-ABI), modelo 77.
 *
 * Segue o capítulo 6 da NT 2026.001 v1.00: ordem dos blocos, especificação dos
 * campos (item 6.7), mensagens obrigatórias (item 6.2), chave e código de barras
 * (item 6.3), QR Code (itens 5.4 e 6.4) e impressão em mais de uma folha
 * (item 6.5), nos formatos retrato (tpImp=1) e paisagem (tpImp=2).
 *
 * @category  Library
 * @package   nfephp-org/sped-da
 * @license   http://www.gnu.org/licenses/lesser.html LGPL v3 or MIT
 * @link      http://github.com/nfephp-org/sped-da for the canonical source repository
 */

use Com\Tecnick\Barcode\Barcode;
use NFePHP\DA\Common\DaCommon;
use NFePHP\DA\Legacy\Dom;
use NFePHP\DA\Legacy\Pdf;

class DanfeAbi extends DaCommon
{
    //margem mínima em cada lado da folha (NT 2026.001, item 6.1)
    const MARGEM_MINIMA = 5;
    //tamanhos de fonte em pontos: a NT exige no mínimo 5 pt nos títulos e 7 pt no conteúdo
    //os tamanhos seguem o DANFE da NF-e: rótulo 6 pt, valor 10 pt negrito, título de bloco 7 pt negrito
    const FONTE_ROTULO = 6;
    const FONTE_CONTEUDO = 10;
    const FONTE_MINIMA_CONTEUDO = 7;
    const FONTE_TABELA = 7;
    const FONTE_TEXTO = 7;
    const FONTE_TITULO_BLOCO = 7;
    const ALTURA_TITULO_BLOCO = 3.2;
    //geometria das caixas de campo do DANFE da NF-e: 7 mm de altura e base do valor 0,5 mm acima do fundo
    const ALTURA_CAMPO = 7;
    const BASE_VALOR = 0.5;
    const ESPACO_ENTRE_BLOCOS = 0.8;
    const ALTURA_CONTINUA = 4;
    const ALTURA_RESERVADO_FISCO = 12;
    const ALTURA_MINIMA_RODAPE = 36;
    const ALTURA_CODIGO_BARRAS = 10;
    const LARGURA_MAXIMA_CODIGO_BARRAS = 80;
    const CINZA = 235;
    const CINZA_ESCURO = 215;
    const TRACO = '—';
    const SEPARADOR = ' – ';
    //campos de texto longo, alinhados à esquerda como nome e endereço no DANFE da NF-e
    const ROTULOS_A_ESQUERDA = [
        'DESCRIÇÃO (OUTRAS ESPÉCIES)',
        'CARTÓRIO DE REGISTRO DE IMÓVEIS',
        'LOGRADOURO',
        'OBSERVAÇÕES SOBRE O LOCAL',
        'NOME DO CORRETOR',
    ];

    //descrições dos campos codificados, conforme o leiaute (Anexo I e NT 2026.001)
    //e a Tabela de Códigos NF-e ABI v1.01
    const TABELAS = [
        'tpNF' => ['0' => 'Simplificado', '1' => 'Completo', '2' => 'Transição'],
        'finNFe' => ['1' => 'NF-e normal', '2' => 'NF-e substituição'],
        'modOper' => [
            '01' => 'Alienação em Geral',
            '02' => 'Arrematação Judicial, Adjudicação ou Remição',
            '03' => 'Cessão ou Transmissão de direitos',
            '04' => 'Permuta',
        ],
        'natOper' => [
            '01' => 'Compra e venda',
            '02' => 'Dação em Pagamento',
            '03' => 'Operações realizadas pelo credor da garantia ou grupo de consórcios',
            '04' => 'Atos societários',
            '05' => 'Doações ou transferências gratuitas',
            '06' => 'Arrematação em leilão judicial',
            '07' => 'Adjudicação',
            '08' => 'Remição',
            '09' => 'Cessão de direitos relativos ao bem imóvel',
            '10' => 'Enfiteuse ou direito superfície',
            '11' => 'Uso / usufruto',
            '12' => 'Direitos reais não enquadrados nos itens anteriores',
            '13' => 'Permuta envolvendo exclusivamente bens imóveis (com ou sem torna)',
            '14' => 'Compra e venda quitada com confissão de dívida e promessa de dação em pagamento '
                . 'nos termos do art. 252, § 6° da LC 214/2025 (com ou sem torna)',
            '15' => 'Permuta não enquadrada nos itens anteriores',
        ],
        'detOper' => [
            '01' => 'Promessa / compromisso de compra e venda',
            '02' => 'Compra e venda definitiva',
            '03' => 'Promessa / compromisso de dação em Pagamento',
            '04' => 'Dação em pagamento definitiva',
            '05' => 'Consolidação da propriedade pelo credor da garantia (art. 200 da LC 214/2025)',
            '06' => 'Consolidação da propriedade pelo grupo de consórcios (art. 204, parag. 3° da LC 214/2025)',
            '07' => 'Alienação pelo credor da garantia',
            '08' => 'Alienação pelo grupo de consórcios',
            '09' => 'Realização ou integralização de capital',
            '10' => 'Incorporação societária',
            '11' => 'Fusão',
            '12' => 'Cisão total ou parcial',
            '13' => 'Extinção de pessoa jurídica (baixa pelo encerramento da liquidação)',
            '14' => 'Desincoporação de bem imóvel pertencente à pessoa jurídica '
                . 'em virtude de redução de capital',
            '15' => 'Doação sem contraprestação em benefício do doador',
            '16' => 'Doação com contraprestação em benefício do doador',
            '17' => 'Cessão onerosa de direitos relativos a promessa ou compromisso de compra e venda',
            '18' => 'Cessão onerosa de direitos sucessórios ou hereditários',
            '19' => 'Cessão onerosa de direitos sobre o imóvel com alienação fiduciária',
            '20' => 'Cessão de direitos do arrematante',
            '21' => 'Cessão de direitos do adjudicatário',
            '22' => 'Constituição de enfiteuse ou aforamento de imóveis dominiais da União',
            '23' => 'Transmissão onerosa da enfiteuse ou do domínio útil',
            '24' => 'Concessão onerosa do direito de superfície',
            '25' => 'Cessão onerosa do direito de superfície',
            '26' => 'Instituição onerosa do uso / usufruto',
            '27' => 'Transmissão ou cessão onerosa do uso / usufruto',
            '28' => 'Concessão onerosa do uso especial para fins de moradia',
            '29' => 'Transmissão ou cessão onerosa do uso especial para fins de moradia',
            '30' => 'Concessão onerosa do direto real de uso',
            '31' => 'Transmissão ou cessão onerosa do direto real de uso',
            '32' => 'Concessão onerosa do direito de laje',
            '33' => 'Cessão onerosa do direito de laje',
            '34' => 'Cessão onerosa de direitos oriundos da imissão provisória na posse',
        ],
        'tpEmit' => [
            '01' => 'Vendedor, Transmitente ou Cedente',
            '02' => 'Comprador, Adquirente ou Cessionário',
            '03' => 'Leiloeiro (em nome do arrematante)',
            '04' => 'Tabelionato de Notas (em nome do vendedor ou transmitente)',
            '05' => 'Junta Comercial (em nome do transmitente)',
            '06' => 'Banco ou instituição financeira (em nome do vendedor ou transmitente)',
            '07' => 'Organização gestora de fundo patrimonial',
            '08' => 'Credor fiduciário (na consolidação da propriedade)',
            '09' => 'Grupo de consórcio (na consolidação da propriedade)',
            '10' => 'Sucessora em virtude de incorporação, cisão ou fusão',
            '11' => 'Instituição administradora em nome do Fundo de Investimento (FII ou Fiagro)',
            '99' => 'Outros Emitentes',
        ],
        'tpPagAnt' => [
            '1' => 'Pagamento antecipado',
            '2' => 'Fornecimento com pagamento realizado anteriormente',
        ],
        //descrições abreviadas, como nos modelos de referência dos itens 6.9 e 6.10
        'indContrib' => ['0' => 'Não contribuinte', '1' => 'Regime regular', '2' => 'Simples Nacional'],
        'tipoImovel' => ['1' => 'Urbano', '2' => 'Rural'],
        'espImovel' => [
            '01' => 'Terreno',
            '02' => 'Casa',
            '03' => 'Apartamento',
            '04' => 'Vaga de garagem',
            '05' => 'Laje',
            '06' => 'Sala',
            '07' => 'Conjunto de salas',
            '08' => 'Loja',
            '09' => 'Sobreloja',
            '10' => 'Estacionamento',
            '11' => 'Barraco',
            '12' => 'Galpão',
            '99' => 'Outros',
        ],
        'enquadramento' => [
            '01' => 'Imóvel Residencial Novo',
            '02' => 'Imóvel Residencial Usado',
            '03' => 'Lote Residencial',
            '04' => 'Não Residencial',
        ],
        'uAreaTotal' => ['m2' => 'Metro quadrado', 'ha' => 'Hectares'],
        'tpInstrumento' => [
            '01' => 'Contrato ou Instrumento particular',
            '02' => 'Contrato ou instrumento particular junto ao Banco ou Instituição financeira',
            '03' => 'Escritura pública',
            '04' => 'Auto de arrematação',
            '05' => 'Auto de adjudicação',
            '06' => 'Decisão Judicial',
            '07' => 'Averbação da consolidação de propriedade',
            '08' => 'Contrato social',
            '09' => 'Alteração contratual',
            '10' => 'Ata de assembléia geral',
            '11' => 'Distrato social',
            '99' => 'Outros',
        ],
        'indIncorpLote' => [
            '1' => 'Alienação decorrente de incorporação',
            '2' => 'Alienação decorrente de loteamento ou desmembramento',
        ],
        'tPag' => [
            '01' => 'Recursos próprios do comprador ou adquirente',
            '02' => 'Recursos de terceiros',
            '03' => 'FGTS',
            '04' => 'Financiamento',
            '05' => 'Consórcio imobiliário',
            '06' => 'Bens ou direitos',
            '07' => 'Outros',
        ],
        'tpEnteGov' => ['1' => 'União', '2' => 'Estados', '3' => 'Distrito Federal', '4' => 'Município'],
        'tpOperGov' => [
            '1' => 'Fornecimento',
            '2' => 'Recebimento do pagamento, conforme fato gerador do IBS/CBS definido no Art. 10 § 2º',
        ],
    ];

    /**
     * @var string
     */
    protected $xml;
    /**
     * @var \NFePHP\DA\Legacy\Dom
     */
    protected $dom;
    /**
     * @var \DOMElement
     */
    protected $infNFeABI;
    /**
     * @var \DOMElement
     */
    protected $ide;
    /**
     * @var \DOMElement
     */
    protected $emit;
    /**
     * @var \DOMElement
     */
    protected $enderEmit;
    /**
     * @var \DOMNodeList
     */
    protected $transmit;
    /**
     * @var \DOMNodeList
     */
    protected $adquirente;
    /**
     * @var \DOMElement
     */
    protected $imovel;
    /**
     * @var \DOMElement
     */
    protected $infOper;
    /**
     * @var \DOMElement
     */
    protected $gInfTrib;
    /**
     * @var \DOMElement
     */
    protected $pag;
    /**
     * @var \DOMElement
     */
    protected $total;
    /**
     * @var \DOMElement
     */
    protected $infAdic;
    /**
     * @var \DOMElement
     */
    protected $infNFeSupl;
    /**
     * @var \DOMElement
     */
    protected $infProt;
    /**
     * 0-Sem DANFE / 1-Retrato / 2-Paisagem
     * @var string
     */
    protected $tpImp;
    /**
     * @var string
     */
    protected $tpEmis;
    /**
     * @var string
     */
    protected $tpAmb;
    /**
     * @var string
     */
    protected $tpNF;
    /**
     * Altura do quadro superior da identificação (emitente, título e chave)
     * @var float
     */
    protected $hQuadro;
    /**
     * @var array
     */
    protected $linhasIdentificacao = [];
    /**
     * Altura do cabeçalho repetido em todas as folhas
     * @var float
     */
    protected $hCabecalho;
    /**
     * Altura do rodapé (Dados adicionais) repetido em todas as folhas
     * @var float
     */
    protected $hRodape;
    /**
     * @var float
     */
    protected $hInformacoes;
    /**
     * @var float
     */
    protected $wInformacoes;
    /**
     * Linhas de informações complementares que cabem no quadro do rodapé
     * @var array
     */
    protected $informacoesRodape = [];
    /**
     * Linhas de informações complementares impressas no corpo da última folha
     * @var array
     */
    protected $informacoesContinuacao = [];
    /**
     * @var array
     */
    protected $linhasFisco = [];
    /**
     * Linhas do Reservado ao Fisco impressas no corpo da última folha
     * @var array
     */
    protected $fiscoContinuacao = [];
    /**
     * @var string
     */
    protected $imagemQrCode = '';
    /**
     * @var float
     */
    protected $ladoQrCode = 0;
    /**
     * @var array
     */
    protected $linhasUrlChave = [];

    /**
     * __construct
     * @param string $xml Conteúdo XML da NF-e ABI (com ou sem a tag nfeabiProc)
     * @throws \Exception
     */
    public function __construct($xml)
    {
        $this->loadDoc($xml);
    }

    /**
     * Carrega o XML e localiza os grupos usados na impressão
     * @param string $xml
     * @throws \Exception
     */
    protected function loadDoc($xml)
    {
        $this->xml = $xml;
        if (empty($xml)) {
            throw new \Exception('Um xml de NF-e ABI deve ser passado ao construtor da classe.');
        }
        $this->dom = new Dom();
        $usarErrosInternos = libxml_use_internal_errors(true);
        $carregado = $this->dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($usarErrosInternos);
        if (!$carregado) {
            throw new \Exception('O xml de NF-e ABI informado é inválido.');
        }
        $this->infNFeABI = $this->dom->getElementsByTagName('infNFeABI')->item(0);
        if (empty($this->infNFeABI)) {
            throw new \Exception('Isso não é uma NF-e ABI.');
        }
        $this->ide = $this->infNFeABI->getElementsByTagName('ide')->item(0);
        if ($this->getTagValue($this->ide, 'mod') != '77') {
            throw new \Exception('O xml deve ser NF-e ABI modelo 77.');
        }
        $this->emit = $this->infNFeABI->getElementsByTagName('emit')->item(0);
        $this->enderEmit = $this->infNFeABI->getElementsByTagName('enderEmit')->item(0);
        $this->transmit = $this->infNFeABI->getElementsByTagName('transmit');
        $this->adquirente = $this->infNFeABI->getElementsByTagName('adquirente');
        $this->imovel = $this->infNFeABI->getElementsByTagName('imovel')->item(0);
        $this->infOper = $this->infNFeABI->getElementsByTagName('infOper')->item(0);
        $this->gInfTrib = $this->infNFeABI->getElementsByTagName('gInfTrib')->item(0);
        $this->pag = $this->infNFeABI->getElementsByTagName('pag')->item(0);
        $this->total = $this->infNFeABI->getElementsByTagName('total')->item(0);
        $this->infAdic = $this->infNFeABI->getElementsByTagName('infAdic')->item(0);
        $this->infNFeSupl = $this->dom->getElementsByTagName('infNFeSupl')->item(0);
        $this->infProt = $this->dom->getElementsByTagName('infProt')->item(0);
        $this->tpImp = $this->getTagValue($this->ide, 'tpImp');
        $this->tpEmis = $this->getTagValue($this->ide, 'tpEmis');
        $this->tpAmb = $this->getTagValue($this->ide, 'tpAmb');
        $this->tpNF = $this->getTagValue($this->ide, 'tpNF');
    }

    /**
     * Monta o PDF
     * @param string $logo
     * @throws \Exception
     */
    protected function monta($logo = '')
    {
        //NT 2026.001, itens 6.1 e 6.8
        if ($this->tpNF === '2') {
            throw new \Exception('A NF-e ABI de transição (tpNF=2) não possui DANFE-ABI.');
        }
        if ($this->tpImp === '0') {
            throw new \Exception('A NF-e ABI foi emitida sem geração de DANFE-ABI (tpImp=0).');
        }
        $this->logomarca = $this->adjustImage($logo);
        //se a orientação estiver em branco utilizar a indicada no XML (tpImp)
        if (empty($this->orientacao)) {
            $this->orientacao = $this->tpImp === '2' ? 'L' : 'P';
        }
        //a NT admite somente o tamanho A4
        $this->papel = 'A4';
        $this->maxW = $this->orientacao === 'L' ? 297 : 210;
        $this->maxH = $this->orientacao === 'L' ? 210 : 297;
        $this->margesq = max(self::MARGEM_MINIMA, (float) $this->margesq);
        $this->margsup = max(self::MARGEM_MINIMA, (float) $this->margsup);
        $this->marginf = max(self::MARGEM_MINIMA, (float) $this->marginf);
        $this->wPrint = $this->maxW - ($this->margesq * 2);
        $this->hPrint = $this->maxH - $this->margsup - $this->marginf;

        $this->pdf = new Pdf($this->orientacao, 'mm', $this->papel);
        $this->pdf->setMargins($this->margesq, $this->margsup);
        $this->pdf->setAutoPageBreak(false);
        $this->pdf->setDrawColor(0, 0, 0);
        $this->pdf->setFillColor(255, 255, 255);
        $this->pdf->open();

        $this->prepararCabecalho();
        $this->prepararRodape();
        $folhas = $this->paginar($this->blocosDoCorpo());
        $totalFolhas = count($folhas);
        foreach ($folhas as $indice => $itens) {
            $this->pdf->addPage($this->orientacao, $this->papel);
            $this->pdf->setLineWidth(0.2);
            $this->pdf->setTextColor(0, 0, 0);
            $this->marcaDagua();
            $this->cabecalho($indice + 1, $totalFolhas);
            foreach ($itens as $item) {
                if ($item['bloco']['tipo'] === 'campos') {
                    $this->desenharCampos($item['y'], $item['bloco'], $item['indices'], $item['continuacao']);
                } else {
                    $this->desenharTabela($item['y'], $item['bloco'], $item['indices'], $item['continuacao']);
                }
            }
            if ($indice + 1 < $totalFolhas) {
                $this->continuaNaFolha($indice + 2, $totalFolhas);
            }
            $this->rodape();
        }
    }

    /**
     * Calcula o conteúdo e as alturas do bloco Identificação da NF-e ABI
     */
    protected function prepararCabecalho()
    {
        list($w1, $w2, $w3) = $this->largurasQuadro();
        $hEmitente = $this->alturaItens($this->itensEmitente($w1 - $this->larguraLogo($w1)));
        $hTitulo = $this->alturaItens($this->itensTitulo('FOLHA 99/99', $w2));
        $hChave = $this->alturaChave($w3);
        $this->hQuadro = max(24, $hEmitente, $hTitulo, $hChave);

        $tipoPagamento = $this->codigoDescricao('tpPagAnt', $this->getTagValue($this->ide, 'tpPagAnt'));
        $protocolo = $this->protocolo();
        $destaqueProtocolo = ['destaque' => empty($this->infProt) && $this->tpEmis === '9'];
        $campos = [
            'PROTOCOLO DE AUTORIZAÇÃO DE USO' => $protocolo,
            'DATA E HORA DE EMISSÃO' => $this->dataHora($this->getTagValue($this->ide, 'dhEmi')),
            'TIPO DO DOCUMENTO' => $this->codigoDescricao('tpNF', $this->tpNF),
            'FINALIDADE' => $this->codigoDescricao('finNFe', $this->getTagValue($this->ide, 'finNFe')),
            'MODALIDADE DA OPERAÇÃO' => $this->codigoDescricao('modOper', $this->getTagValue($this->ide, 'modOper')),
            'DETALHAMENTO DA OPERAÇÃO' => $this->codigoDescricao(
                'detOper',
                $this->getTagValue($this->ide, 'detOper')
            ),
            'NATUREZA DA OPERAÇÃO' => $this->codigoDescricao('natOper', $this->getTagValue($this->ide, 'natOper')),
            'TIPO DO EMITENTE' => $this->codigoDescricao('tpEmit', $this->getTagValue($this->emit, 'tpEmit')),
            'TIPO DE PAGAMENTO' => $tipoPagamento,
        ];
        if ($this->orientacao === 'P') {
            $linhas = [
                [
                    ['PROTOCOLO DE AUTORIZAÇÃO DE USO', 0.40, $destaqueProtocolo],
                    ['DATA E HORA DE EMISSÃO', 0.22],
                    ['TIPO DO DOCUMENTO', 0.19],
                    ['FINALIDADE', 0.19],
                ],
                [['MODALIDADE DA OPERAÇÃO', 0.31], ['DETALHAMENTO DA OPERAÇÃO', 0.31], ['TIPO DO EMITENTE', 0.38]],
                [['NATUREZA DA OPERAÇÃO', 0.62], ['TIPO DE PAGAMENTO', 0.38]],
            ];
        } else {
            $linhas = [
                [
                    ['PROTOCOLO DE AUTORIZAÇÃO DE USO', 0.25, $destaqueProtocolo],
                    ['DATA E HORA DE EMISSÃO', 0.15],
                    ['TIPO DO DOCUMENTO', 0.12],
                    ['FINALIDADE', 0.12],
                    ['TIPO DO EMITENTE', 0.23],
                    ['TIPO DE PAGAMENTO', 0.13],
                ],
                [
                    ['MODALIDADE DA OPERAÇÃO', 0.21],
                    ['DETALHAMENTO DA OPERAÇÃO', 0.29],
                    ['NATUREZA DA OPERAÇÃO', 0.50],
                ],
            ];
        }
        $this->linhasIdentificacao = [];
        $this->hCabecalho = $this->hQuadro;
        foreach ($linhas as $linha) {
            $definicao = [];
            foreach ($linha as $celula) {
                $definicao[] = [$celula[0], $campos[$celula[0]], $celula[1], isset($celula[2]) ? $celula[2] : []];
            }
            $linhaCampos = $this->linhaCampos($definicao);
            $this->linhasIdentificacao[] = $linhaCampos;
            $this->hCabecalho += $linhaCampos['h'];
        }
    }

    /**
     * Calcula o conteúdo e as alturas do bloco Dados adicionais
     */
    protected function prepararRodape()
    {
        $fracao = $this->orientacao === 'P' ? 0.67 : 0.75;
        $this->wInformacoes = round($this->wPrint * $fracao, 2);
        $wQrCode = $this->wPrint - $this->wInformacoes;
        $qrCode = $this->getTagValue($this->infNFeSupl, 'qrCode');
        $urlChave = $this->getTagValue($this->infNFeSupl, 'urlChave');
        $this->imagemQrCode = '';
        $this->ladoQrCode = 0;
        $lado = 0;
        if ($qrCode !== '') {
            //dimensões mínimas e margem livre de 4 módulos (NT 2026.001, item 5.4)
            $lado = $this->tpEmis === '9' ? 35 : 25;
            if (strlen($qrCode) > 600) {
                $lado = 40;
            }
            $barcode = new Barcode();
            $bobj = $barcode->getBarcodeObj('QRCODE,M', $qrCode, -4, -4, 'black', [-4, -4, -4, -4])
                ->setBackgroundColor('white');
            $modulos = $bobj->getArray()['ncols'];
            $this->ladoQrCode = $lado * ($modulos + 8) / $modulos;
            $this->imagemQrCode = 'data://text/plain;base64,' . base64_encode($bobj->getPngData());
        }
        $this->linhasUrlChave = $this->quebrarLinhas(
            "Consulte pela chave de acesso em:\n" . $urlChave,
            $wQrCode - 1.5,
            $this->fonte(self::FONTE_TEXTO)
        );
        $hQrCode = $this->yConteudo() + $this->ladoQrCode + 1
            + count($this->linhasUrlChave) * $this->alturaLinha(self::FONTE_TEXTO) + 1.5;
        $hCaixa = max(self::ALTURA_MINIMA_RODAPE, $hQrCode);
        $this->hRodape = self::ALTURA_TITULO_BLOCO + $hCaixa;
        $this->hInformacoes = $hCaixa - self::ALTURA_RESERVADO_FISCO;

        //o quadro tem altura fixa; o excedente vai para o corpo da última folha (item 6.5)
        $fonte = $this->fonte(self::FONTE_TEXTO);
        $linhas = $this->quebrarLinhas($this->textoInformacoesComplementares(), $this->wInformacoes - 1.5, $fonte);
        $capacidade = $this->capacidadeLinhas($this->hInformacoes);
        $this->informacoesContinuacao = [];
        $this->informacoesRodape = $linhas;
        if (count($linhas) > $capacidade) {
            $this->informacoesRodape = array_slice($linhas, 0, $capacidade - 1);
            $this->informacoesRodape[] = 'CONTINUA NO CORPO DA ÚLTIMA FOLHA';
            $this->informacoesContinuacao = array_slice($linhas, $capacidade - 1);
        }
        //o Reservado ao Fisco segue a mesma regra, para nenhum conteúdo do XML se perder (item 6.6)
        $linhas = $this->quebrarLinhas($this->textoFisco(), $this->wInformacoes - 1.5, $fonte);
        $capacidade = $this->capacidadeLinhas(self::ALTURA_RESERVADO_FISCO);
        $this->fiscoContinuacao = [];
        $this->linhasFisco = $linhas;
        if (count($linhas) > $capacidade) {
            $this->linhasFisco = array_slice($linhas, 0, $capacidade - 1);
            $this->linhasFisco[] = 'CONTINUA NO CORPO DA ÚLTIMA FOLHA';
            $this->fiscoContinuacao = array_slice($linhas, $capacidade - 1);
        }
    }

    /**
     * Monta os blocos do corpo na ordem do item 6.1 da NT
     * @return array
     */
    protected function blocosDoCorpo()
    {
        $blocos = [];
        $transmitentes = $this->linhasParticipantes($this->transmit, 'nTransmit', 'pTransIndiv');
        $adquirentes = $this->linhasParticipantes($this->adquirente, 'nAdquir', 'pAquisicao');
        if ($this->orientacao === 'P') {
            $colunas = [
                ['Nº', 0.04, 'C'],
                ['CPF/CNPJ', 0.18, 'L'],
                ['NOME / RAZÃO SOCIAL', 0.39, 'L'],
                ['PROPORÇÃO TRANSMITIDA', 0.14, 'R'],
                ['CONTRIBUINTE IBS/CBS', 0.15, 'C'],
                ['DECLARANTE', 0.10, 'C'],
            ];
            if (!empty($transmitentes)) {
                $blocos[] = $this->tabela('TRANSMITENTES', $colunas, $transmitentes);
            }
            $colunas[3][0] = 'PERCENTUAL DE AQUISIÇÃO';
            if (!empty($adquirentes)) {
                $blocos[] = $this->tabela('ADQUIRENTES', $colunas, $adquirentes);
            }
        } elseif (!empty($transmitentes) || !empty($adquirentes)) {
            //no formato paisagem as listagens podem ser apresentadas lado a lado (item 6.1)
            $colunas = [];
            foreach (['PROPORÇÃO TRANSMITIDA', 'PERCENTUAL DE AQUISIÇÃO'] as $percentual) {
                $colunas = array_merge($colunas, [
                    ['Nº', 0.04, 'C'],
                    ['CPF/CNPJ', 0.125, 'L'],
                    ['NOME / RAZÃO SOCIAL', 0.155, 'L'],
                    [$percentual, 0.085, 'R'],
                    ['CONTRIB.', 0.05, 'C'],
                    ['DECL.', 0.045, 'C'],
                ]);
            }
            $vazio = array_fill(0, 6, '');
            $linhas = [];
            $quantidade = max(count($transmitentes), count($adquirentes));
            for ($i = 0; $i < $quantidade; $i++) {
                $linhas[] = array_merge(
                    isset($transmitentes[$i]) ? $transmitentes[$i] : $vazio,
                    isset($adquirentes[$i]) ? $adquirentes[$i] : $vazio
                );
            }
            $blocos[] = $this->tabela(
                'TRANSMITENTES E ADQUIRENTES',
                $colunas,
                $linhas,
                [['TRANSMITENTES', 0.5], ['ADQUIRENTES', 0.5]]
            );
        }
        if (!empty($this->imovel)) {
            $blocos[] = $this->blocoCampos('IDENTIFICAÇÃO DO IMÓVEL', $this->linhasImovel());
        }
        if (!empty($this->infOper)) {
            $blocos[] = $this->blocoCampos('INFORMAÇÕES DA OPERAÇÃO', $this->linhasOperacao());
        }
        foreach ($this->tabelasPagamento() as $tabela) {
            $blocos[] = $tabela;
        }
        if (!empty($this->gInfTrib)) {
            $blocos[] = $this->blocoCampos('CÁLCULO DO IBS E DA CBS (DECLARANTE)', $this->linhasCalculo());
        }
        $continuacoes = [
            'INFORMAÇÕES COMPLEMENTARES (CONTINUAÇÃO)' => $this->informacoesContinuacao,
            'RESERVADO AO FISCO (CONTINUAÇÃO)' => $this->fiscoContinuacao,
        ];
        foreach ($continuacoes as $titulo => $continuacao) {
            if (empty($continuacao)) {
                continue;
            }
            $linhas = [];
            foreach ($continuacao as $linha) {
                $linhas[] = [$linha];
            }
            $tabela = $this->tabela($titulo, [['', 1, 'L']], $linhas, [], false);
            $tabela['ultimaFolha'] = true;
            $blocos[] = $tabela;
        }
        return $blocos;
    }

    /**
     * Distribui os blocos do corpo pelas folhas (NT 2026.001, item 6.5)
     *
     * Blocos de campos e linhas de listagem não são divididos entre folhas. Um bloco
     * de campos maior que a área útil inteira (ex.: dezenas de corretores) é dividido
     * por linha, para não invadir o rodapé. As continuações das informações
     * complementares e do fisco vão inteiras para a última folha. Cada folha recebe
     * ao menos um item, então não há folha só com cabeçalho e rodapé.
     *
     * @param array $blocos
     * @return array lista de folhas, cada uma com os itens e a posição vertical de cada um
     */
    protected function paginar(array $blocos)
    {
        $topo = $this->margsup + $this->hCabecalho + self::ESPACO_ENTRE_BLOCOS;
        $limite = $this->maxH - $this->marginf - $this->hRodape - self::ALTURA_CONTINUA;
        $folhas = [[]];
        $folha = 0;
        $y = $topo;
        $continuacoesIniciadas = false;
        foreach ($blocos as $k => $bloco) {
            $necessario = $bloco['h'];
            if (!empty($bloco['ultimaFolha']) && !$continuacoesIniciadas) {
                //as continuações são os últimos blocos e precisam caber juntas na folha atual
                $continuacoesIniciadas = true;
                $necessario = 0;
                foreach (array_slice($blocos, $k) as $restante) {
                    $necessario += $restante['h'] + self::ESPACO_ENTRE_BLOCOS;
                }
            }
            $mudaDeFolha = $bloco['tipo'] === 'campos' || !empty($bloco['ultimaFolha'])
                ? $y + $necessario > $limite
                : false;
            if ($mudaDeFolha && !empty($folhas[$folha])) {
                $folhas[++$folha] = [];
                $y = $topo;
            }
            $indices = [];
            $yInicio = $y;
            $continuacao = false;
            foreach ($bloco['alturas'] as $i => $h) {
                $necessario = $h + (empty($indices) ? $bloco['hInicio'] : 0);
                if ($y + $necessario > $limite && !(empty($indices) && empty($folhas[$folha]))) {
                    if (!empty($indices)) {
                        $folhas[$folha][] = [
                            'bloco' => $bloco,
                            'y' => $yInicio,
                            'indices' => $indices,
                            'continuacao' => $continuacao,
                        ];
                        $continuacao = true;
                    }
                    $folhas[++$folha] = [];
                    $y = $topo;
                    $indices = [];
                }
                if (empty($indices)) {
                    $yInicio = $y;
                    $y += $bloco['hInicio'];
                }
                $indices[] = $i;
                $y += $h;
            }
            if (!empty($indices)) {
                $folhas[$folha][] = [
                    'bloco' => $bloco,
                    'y' => $yInicio,
                    'indices' => $indices,
                    'continuacao' => $continuacao,
                ];
                $y += self::ESPACO_ENTRE_BLOCOS;
            }
        }
        return $folhas;
    }

    /**
     * Imprime o bloco Identificação da NF-e ABI, repetido em todas as folhas.
     * O título do bloco não é impresso: no modelo da NT ele só identifica o bloco, como no DANFE da NF-e
     * @param int $folha
     * @param int $totalFolhas
     */
    protected function cabecalho($folha, $totalFolhas)
    {
        $x = $this->margesq;
        $y = $this->margsup;
        list($w1, $w2, $w3) = $this->largurasQuadro();
        $h = $this->hQuadro;
        $this->caixa($x, $y, $w1, $h);
        $this->caixa($x + $w1, $y, $w2, $h);
        $this->caixa($x + $w1 + $w2, $y, $w3, $h);

        //emitente
        $wLogo = $this->larguraLogo($w1);
        if ($wLogo > 0) {
            $logoInfo = getimagesize($this->logomarca);
            $wImagem = $wLogo - 2;
            $hImagem = $wImagem * $logoInfo[1] / $logoInfo[0];
            if ($hImagem > $h - 4) {
                $hImagem = $h - 4;
                $wImagem = $hImagem * $logoInfo[0] / $logoInfo[1];
            }
            $this->pdf->image($this->logomarca, $x + 1, $y + ($h - $hImagem) / 2, $wImagem, $hImagem, 'jpeg');
        }
        $this->desenharItens($x + $wLogo, $y + 0.4, $this->itensEmitente($w1 - $wLogo));

        //título, número, série e folha
        $this->desenharItens($x + $w1, $y + 1, $this->itensTitulo('FOLHA ' . $folha . '/' . $totalFolhas, $w2));

        //código de barras e chave de acesso (item 6.3)
        $x3 = $x + $w1 + $w2;
        $chave = $this->chaveAcesso();
        $wBarras = min(self::LARGURA_MAXIMA_CODIGO_BARRAS, $w3 - 6);
        $this->pdf->setFillColor(0, 0, 0);
        $this->pdf->code128($x3 + ($w3 - $wBarras) / 2, $y + 1.5, $chave, $wBarras, self::ALTURA_CODIGO_BARRAS);
        $this->pdf->setFillColor(255, 255, 255);
        $y3 = $y + self::ALTURA_CODIGO_BARRAS + 3;
        $this->pdf->line($x3, $y3, $x3 + $w3, $y3);
        $itens = $this->itensChave($w3);
        $this->desenharItens($x3, $y3 + 0.4, [$itens[0], $itens[1]]);
        $y3 += 0.4 + $this->alturaItens([$itens[0], $itens[1]]) + 0.4;
        $this->pdf->line($x3, $y3, $x3 + $w3, $y3);
        $this->desenharItens($x3, $y3 + 0.4, [$itens[2]]);

        $y += $h;
        foreach ($this->linhasIdentificacao as $linha) {
            $this->desenharLinhaCampos($y, $linha);
            $y += $linha['h'];
        }
    }

    /**
     * Imprime o bloco Dados adicionais, repetido e ancorado no fim de todas as folhas
     */
    protected function rodape()
    {
        $x = $this->margesq;
        $y = $this->maxH - $this->marginf - $this->hRodape;
        $y += $this->tituloBloco($y, 'DADOS ADICIONAIS');
        $hCaixa = $this->hRodape - self::ALTURA_TITULO_BLOCO;
        $wQrCode = $this->wPrint - $this->wInformacoes;
        //rótulos do rodapé em negrito, como no DANFE da NF-e
        $fonteRotulo = $this->fonte(self::FONTE_ROTULO, 'B');
        $fonteTexto = $this->fonte(self::FONTE_TEXTO);

        $this->caixa($x, $y, $this->wInformacoes, $this->hInformacoes);
        $this->texto($x, $y + 0.15, $this->wInformacoes, 'INFORMAÇÕES COMPLEMENTARES', $fonteRotulo);
        $informacoes = implode("\n", $this->informacoesRodape);
        $this->texto($x, $y + $this->yConteudo(), $this->wInformacoes, $informacoes, $fonteTexto);

        $yFisco = $y + $this->hInformacoes;
        $this->caixa($x, $yFisco, $this->wInformacoes, self::ALTURA_RESERVADO_FISCO);
        $this->texto($x, $yFisco + 0.15, $this->wInformacoes, 'RESERVADO AO FISCO', $fonteRotulo);
        $fisco = implode("\n", $this->linhasFisco);
        $this->texto($x, $yFisco + $this->yConteudo(), $this->wInformacoes, $fisco, $fonteTexto);

        //nada é sobreposto à área do QR Code (item 6.4)
        $xQr = $x + $this->wInformacoes;
        $this->caixa($xQr, $y, $wQrCode, $hCaixa);
        $this->texto($xQr, $y + 0.15, $wQrCode, 'CONSULTA VIA QR CODE', $fonteRotulo);
        $yImagem = $y + $this->yConteudo();
        if ($this->imagemQrCode !== '') {
            $this->pdf->image(
                $this->imagemQrCode,
                $xQr + ($wQrCode - $this->ladoQrCode) / 2,
                $yImagem,
                $this->ladoQrCode,
                $this->ladoQrCode,
                'PNG'
            );
        }
        $this->texto(
            $xQr,
            $yImagem + $this->ladoQrCode + 1,
            $wQrCode,
            implode("\n", $this->linhasUrlChave),
            $fonteTexto,
            'C'
        );
    }

    /**
     * Imprime a expressão de continuação ao final do corpo da folha
     * @param int $proximaFolha
     * @param int $totalFolhas
     */
    protected function continuaNaFolha($proximaFolha, $totalFolhas)
    {
        $y = $this->maxH - $this->marginf - $this->hRodape - self::ALTURA_CONTINUA;
        $this->pdf->textBox(
            $this->margesq,
            $y + 0.5,
            $this->wPrint,
            self::ALTURA_CONTINUA - 1,
            'CONTINUA NA FOLHA ' . $proximaFolha . '/' . $totalFolhas,
            $this->fonte(self::FONTE_TEXTO, 'B'),
            'T',
            'C',
            false,
            '',
            false
        );
    }

    /**
     * Imprime a marca d'água quando o documento não tem uso autorizado ou foi cancelado
     *
     * A mensagem de homologação é impressa nas informações complementares (item 6.2).
     */
    protected function marcaDagua()
    {
        $mensagens = [];
        $cStat = $this->getTagValue($this->infProt, 'cStat');
        if ($this->cancelFlag) {
            $mensagens[] = 'NF-e ABI CANCELADA';
        } elseif (empty($this->infProt) && $this->tpEmis !== '9') {
            $mensagens[] = 'NF-e ABI NÃO AUTORIZADA';
        } elseif (!empty($this->infProt) && !in_array($cStat, ['100', '150'], true)) {
            $mensagens[] = 'NF-e ABI NÃO AUTORIZADA';
        }
        if (empty($mensagens)) {
            return;
        }
        $mensagens[] = 'SEM VALOR FISCAL';
        $h = 15;
        $y = $this->maxH / 2 - (count($mensagens) * $h) / 2;
        $this->pdf->setTextColor(190, 190, 190);
        foreach ($mensagens as $mensagem) {
            $this->pdf->textBox(
                $this->margesq,
                $y,
                $this->wPrint,
                $h,
                $mensagem,
                $this->fonte(40, 'B'),
                'C',
                'C',
                false
            );
            $y += $h;
        }
        $this->pdf->setTextColor(0, 0, 0);
    }

    /**
     * @return array linhas do bloco Identificação do imóvel
     */
    protected function linhasImovel()
    {
        $imovel = $this->imovel;
        $cadastro = $imovel->getElementsByTagName('cadastro')->item(0);
        $ender = $imovel->getElementsByTagName('enderImovel')->item(0);
        $espImovel = $this->getTagValue($imovel, 'espImovel');
        $area = $this->getTagValue($imovel, 'areaTotal');
        $v = [
            'TIPO DO IMÓVEL' => $this->codigoDescricao('tipoImovel', $this->getTagValue($imovel, 'tipo')),
            'ESPÉCIE DO IMÓVEL' => $this->codigoDescricao('espImovel', $espImovel),
            'DESCRIÇÃO (OUTRAS ESPÉCIES)' => $espImovel === '99'
                ? $this->getTagValue($imovel, 'xOutrosEspecies')
                : '',
            'ENQUADRAMENTO DO IMÓVEL' => $this->codigoDescricao(
                'enquadramento',
                $this->getTagValue($imovel, 'enquadramento')
            ),
            'ÁREA TOTAL DO IMÓVEL' => $area === '' ? '' : $this->numero($area, 2),
            'UNIDADE DE MEDIDA' => $this->codigoDescricao('uAreaTotal', $this->getTagValue($imovel, 'uAreaTotal')),
            'MATRÍCULA OU TRANSCRIÇÃO' => $this->getTagValue($imovel, 'matricTransc'),
            'CARTÓRIO DE REGISTRO DE IMÓVEIS' => $this->getTagValue($imovel, 'cartorioRegistro'),
            'CIB' => $this->getTagValue($cadastro, 'cCIB'),
            'IPTU' => $this->getTagValue($cadastro, 'indIPTU') === '1' ? $this->getTagValue($cadastro, 'nIptu') : '',
            'INCRA' => $this->getTagValue($cadastro, 'indIncra') === '1' ? $this->getTagValue($cadastro, 'nIncra') : '',
            'RIP' => $this->getTagValue($cadastro, 'indRIP') === '1' ? $this->getTagValue($cadastro, 'nRIP') : '',
            'LOGRADOURO' => $this->getTagValue($ender, 'xLgr'),
            'NÚMERO' => $this->getTagValue($ender, 'nro'),
            'COMPLEMENTO' => $this->getTagValue($ender, 'xCpl'),
            'BAIRRO / LOCALIDADE' => $this->getTagValue($ender, 'xBairro'),
            'MUNICÍPIO / UF' => $this->juntar(
                [$this->getTagValue($ender, 'xMun'), $this->getTagValue($ender, 'UF')],
                self::SEPARADOR
            ),
            'CEP' => $this->cep($this->getTagValue($ender, 'CEP')),
        ];
        if ($this->orientacao === 'P') {
            $grade = [
                [['TIPO DO IMÓVEL', 0.25], ['ESPÉCIE DO IMÓVEL', 0.25], ['DESCRIÇÃO (OUTRAS ESPÉCIES)', 0.50]],
                [['ENQUADRAMENTO DO IMÓVEL', 0.50], ['ÁREA TOTAL DO IMÓVEL', 0.25], ['UNIDADE DE MEDIDA', 0.25]],
                [['MATRÍCULA OU TRANSCRIÇÃO', 0.25], ['CARTÓRIO DE REGISTRO DE IMÓVEIS', 0.75]],
                [['CIB', 0.25], ['IPTU', 0.25], ['INCRA', 0.25], ['RIP', 0.25]],
                [['LOGRADOURO', 0.50], ['NÚMERO', 0.17], ['COMPLEMENTO', 0.33]],
                [['BAIRRO / LOCALIDADE', 0.33], ['MUNICÍPIO / UF', 0.42], ['CEP', 0.25]],
            ];
        } else {
            $grade = [
                [
                    ['TIPO DO IMÓVEL', 0.125],
                    ['ESPÉCIE DO IMÓVEL', 0.125],
                    ['DESCRIÇÃO (OUTRAS ESPÉCIES)', 0.25],
                    ['ENQUADRAMENTO DO IMÓVEL', 0.25],
                    ['ÁREA TOTAL DO IMÓVEL', 0.125],
                    ['UNIDADE DE MEDIDA', 0.125],
                ],
                [
                    ['MATRÍCULA OU TRANSCRIÇÃO', 0.125],
                    ['CARTÓRIO DE REGISTRO DE IMÓVEIS', 0.29],
                    ['CIB', 0.16],
                    ['IPTU', 0.15],
                    ['INCRA', 0.15],
                    ['RIP', 0.125],
                ],
                [
                    ['LOGRADOURO', 0.29],
                    ['NÚMERO', 0.085],
                    ['COMPLEMENTO', 0.165],
                    ['BAIRRO / LOCALIDADE', 0.165],
                    ['MUNICÍPIO / UF', 0.165],
                    ['CEP', 0.13],
                ],
            ];
        }
        $linhas = $this->gradeCampos($grade, $v);
        $obs = $this->getTagValue($imovel, 'obsLocalImovel');
        if ($obs !== '') {
            $linhas[] = $this->linhaCampos([['OBSERVAÇÕES SOBRE O LOCAL', $obs, 1]]);
        }
        return $linhas;
    }

    /**
     * @return array linhas do bloco Informações da operação
     */
    protected function linhasOperacao()
    {
        $oper = $this->infOper;
        $instrumento = $oper->getElementsByTagName('instrumento')->item(0);
        $incorp = $oper->getElementsByTagName('gIncorpLote')->item(0);
        $redAjuste = $oper->getElementsByTagName('gRedAjusteImovel')->item(0);
        $tpInstrumento = $this->getTagValue($instrumento, 'tpInstrumento');
        $descricaoInstrumento = $this->codigoDescricao('tpInstrumento', $tpInstrumento);
        if ($tpInstrumento === '99' && $this->getTagValue($instrumento, 'xOutrosInst') !== '') {
            $descricaoInstrumento = '99' . self::SEPARADOR . $this->getTagValue($instrumento, 'xOutrosInst');
        }
        $indTorna = $this->getTagValue($oper, 'indTorna');
        $indRedSocial = $this->getTagValue($oper, 'indRedSocial');
        $redutorSocial = $this->simNao($indRedSocial);
        if ($indRedSocial === '1' && $this->getTagValue($oper, 'vRedSocial') !== '') {
            $redutorSocial .= self::SEPARADOR . $this->moeda($this->getTagValue($oper, 'vRedSocial'));
        }
        $indIncorpLote = $this->getTagValue($incorp, 'indIncorpLote');
        $incorporacao = $indIncorpLote === '0'
            ? 'Não'
            : $this->codigoDescricao('indIncorpLote', $indIncorpLote);
        $v = [
            'PROPORÇÃO TRANSMITIDA' => $this->percentual($this->getTagValue($oper, 'pTransImovel')),
            'VALOR DA OPERAÇÃO' => $this->moeda($this->getTagValue($oper, 'vTotalOperacao')),
            'INSTRUMENTO' => $descricaoInstrumento,
            'DATA DO INSTRUMENTO' => $this->data($this->getTagValue($instrumento, 'dtInstrumento')),
            'PERMUTA COM TORNA' => $this->simNao($indTorna),
            'VALOR DA TORNA' => $indTorna === '1' ? $this->moeda($this->getTagValue($oper, 'vTorna')) : '',
            'REDUTOR DE AJUSTE DO IMÓVEL' => $this->moeda($this->getTagValue($redAjuste, 'vRedAjusteImovel')),
            'REDUTOR SOCIAL' => $redutorSocial,
            'INCORPORAÇÃO / LOTEAMENTO' => $incorporacao,
            'CNPJ DO EMPREENDIMENTO' => $this->cnpj($this->getTagValue($incorp, 'CNPJempImob')),
            'CIB DA OBRA' => $this->getTagValue($incorp, 'cCIBObra'),
            'CNO' => $this->getTagValue($incorp, 'CNO'),
            'INTERMEDIAÇÃO / CORRETAGEM' => $this->simNao($this->getTagValue($oper, 'indIntermedCorret')),
        ];
        $corretores = [];
        foreach ($oper->getElementsByTagName('gIntermedCorret') as $corretor) {
            $corretores[] = [
                'n' => $corretor->getAttribute('nCorretagem'),
                'doc' => $this->documento($corretor),
                'nome' => $this->getTagValue($corretor, 'xNome'),
                'valor' => $this->moeda($this->getTagValue($corretor, 'vCorretagem')),
            ];
        }
        if ($this->orientacao === 'P') {
            $v['PERMUTA COM TORNA'] = $this->simNao($indTorna);
            $linhas = $this->gradeCampos([
                [
                    ['PROPORÇÃO TRANSMITIDA', 0.17],
                    ['VALOR DA OPERAÇÃO', 0.25],
                    ['INSTRUMENTO', 0.33],
                    ['DATA DO INSTRUMENTO', 0.25],
                ],
                [
                    ['PERMUTA COM TORNA', 0.25],
                    ['VALOR DA TORNA', 0.25],
                    ['REDUTOR DE AJUSTE DO IMÓVEL', 0.25],
                    ['REDUTOR SOCIAL', 0.25],
                ],
                [
                    ['INCORPORAÇÃO / LOTEAMENTO', 0.25],
                    ['CNPJ DO EMPREENDIMENTO', 0.25],
                    ['CIB DA OBRA', 0.25],
                    ['CNO', 0.25],
                ],
            ], $v);
            //intermediação em linha adicional do bloco, quando informada (item 6.7)
            if ($this->getTagValue($oper, 'indIntermedCorret') !== '' || !empty($corretores)) {
                $primeiro = !empty($corretores) ? array_shift($corretores) : ['doc' => '', 'nome' => '', 'valor' => ''];
                $linhas[] = $this->linhaCampos([
                    ['INTERMEDIAÇÃO / CORRETAGEM', $v['INTERMEDIAÇÃO / CORRETAGEM'], 0.25],
                    ['CPF/CNPJ DO CORRETOR', $primeiro['doc'], 0.25],
                    ['NOME DO CORRETOR', $primeiro['nome'], 0.30],
                    ['VALOR DA CORRETAGEM', $primeiro['valor'], 0.20],
                ]);
            }
            $larguras = [0.25, 0.25, 0.30, 0.20];
        } else {
            $v['PERMUTA C/ TORNA'] = $v['PERMUTA COM TORNA'];
            $linhas = $this->gradeCampos([
                [
                    ['PROPORÇÃO TRANSMITIDA', 0.125],
                    ['VALOR DA OPERAÇÃO', 0.165],
                    ['INSTRUMENTO', 0.17],
                    ['DATA DO INSTRUMENTO', 0.125],
                    ['PERMUTA C/ TORNA', 0.085],
                    ['VALOR DA TORNA', 0.165],
                    ['REDUTOR DE AJUSTE DO IMÓVEL', 0.165],
                ],
                [
                    ['REDUTOR SOCIAL', 0.125],
                    ['INCORPORAÇÃO / LOTEAMENTO', 0.165],
                    ['CNPJ DO EMPREENDIMENTO', 0.17],
                    ['CIB DA OBRA', 0.125],
                    ['CNO', 0.165],
                    ['INTERMEDIAÇÃO / CORRETAGEM', 0.25],
                ],
            ], $v);
            $larguras = [0.125, 0.165, 0.46, 0.25];
        }
        foreach ($corretores as $corretor) {
            $linhas[] = $this->linhaCampos([
                ['CORRETOR', $corretor['n'], $larguras[0]],
                ['CPF/CNPJ DO CORRETOR', $corretor['doc'], $larguras[1]],
                ['NOME DO CORRETOR', $corretor['nome'], $larguras[2]],
                ['VALOR DA CORRETAGEM', $corretor['valor'], $larguras[3]],
            ]);
        }
        return $linhas;
    }

    /**
     * @return array linhas do bloco Cálculo do IBS e da CBS
     */
    protected function linhasCalculo()
    {
        $trib = $this->gInfTrib;
        $gIBSCBS = $trib->getElementsByTagName('gIBSCBS')->item(0);
        $gIBSUF = $trib->getElementsByTagName('gIBSUF')->item(0);
        $gIBSMun = $trib->getElementsByTagName('gIBSMun')->item(0);
        $gCBS = $trib->getElementsByTagName('gCBS')->item(0);
        $tribTot = !empty($this->total) ? $this->total->getElementsByTagName('tribTot')->item(0) : null;
        $redutor = function ($tag) use ($gIBSCBS) {
            if (empty($gIBSCBS)) {
                return '';
            }
            $valor = $this->getTagValue($gIBSCBS, $tag);
            return $this->numero($valor === '' ? '0' : $valor, 2);
        };
        $totalIbs = '';
        if (!empty($tribTot)) {
            $totalIbs = $this->moeda(
                (float) $this->getTagValue($tribTot, 'vIBSUF') + (float) $this->getTagValue($tribTot, 'vIBSMun')
            );
        }
        $v = [
            'CST' => $this->getTagValue($trib, 'CST'),
            'CCLASSTRIB' => $this->getTagValue($trib, 'cClassTrib'),
            'VALOR DA OPERAÇÃO' => $this->numero($this->getTagValue($gIBSCBS, 'vOperacIndiv'), 2),
            'REDUTOR DE AJUSTE' => $redutor('vRedAjusteIndiv'),
            'REDUTOR SOCIAL' => $redutor('vRedSocialIndiv'),
            'BASE DE CÁLCULO' => $this->numero($this->getTagValue($gIBSCBS, 'vBC'), 2),
            'ALÍQ. IBS UF' => $this->aliquota($gIBSUF, 'pIBSUF'),
            'VALOR IBS UF' => $this->numero($this->getTagValue($gIBSUF, 'vIBSUF'), 2),
            'ALÍQ. IBS MUN.' => $this->aliquota($gIBSMun, 'pIBSMun'),
            'VALOR IBS MUN.' => $this->numero($this->getTagValue($gIBSMun, 'vIBSMun'), 2),
            'ALÍQ. CBS' => $this->aliquota($gCBS, 'pCBS'),
            'VALOR CBS' => $this->numero($this->getTagValue($gCBS, 'vCBS'), 2),
            'VALOR TOTAL DO IBS' => $totalIbs,
            'VALOR TOTAL DA CBS' => $this->moeda($this->getTagValue($tribTot, 'vCBS')),
            'VALOR TOTAL DA NF-E ABI' => $this->moeda($this->getTagValue($this->total, 'vNF')),
        ];
        $destaque = ['destaque' => true];
        if ($this->orientacao === 'P') {
            $linhas = $this->gradeCampos([
                [
                    ['CST', 1 / 6],
                    ['CCLASSTRIB', 1 / 6],
                    ['VALOR DA OPERAÇÃO', 1 / 6],
                    ['REDUTOR DE AJUSTE', 1 / 6],
                    ['REDUTOR SOCIAL', 1 / 6],
                    ['BASE DE CÁLCULO', 1 / 6],
                ],
                [
                    ['ALÍQ. IBS UF', 1 / 6],
                    ['VALOR IBS UF', 1 / 6],
                    ['ALÍQ. IBS MUN.', 1 / 6],
                    ['VALOR IBS MUN.', 1 / 6],
                    ['ALÍQ. CBS', 1 / 6],
                    ['VALOR CBS', 1 / 6],
                ],
            ], $v);
            $linhas = array_merge($linhas, $this->linhasAdicionaisCalculo());
            $linhas = array_merge($linhas, $this->gradeCampos([
                [
                    ['VALOR TOTAL DO IBS', 1 / 3],
                    ['VALOR TOTAL DA CBS', 1 / 3],
                    ['VALOR TOTAL DA NF-E ABI', 1 / 3, $destaque],
                ],
            ], $v));
            return $linhas;
        }
        $linhas = $this->gradeCampos([
            [
                ['CST', 0.1],
                ['CCLASSTRIB', 0.1],
                ['VALOR DA OPERAÇÃO', 0.1],
                ['REDUTOR DE AJUSTE', 0.1],
                ['REDUTOR SOCIAL', 0.1],
                ['BASE DE CÁLCULO', 0.1],
                ['ALÍQ. IBS UF', 0.1],
                ['VALOR IBS UF', 0.1],
                ['ALÍQ. IBS MUN.', 0.1],
                ['VALOR IBS MUN.', 0.1],
            ],
            [
                ['ALÍQ. CBS', 0.125],
                ['VALOR CBS', 0.125],
                ['VALOR TOTAL DO IBS', 0.21],
                ['VALOR TOTAL DA CBS', 0.21],
                ['VALOR TOTAL DA NF-E ABI', 0.33, $destaque],
            ],
        ], $v);
        return array_merge($linhas, $this->linhasAdicionaisCalculo());
    }

    /**
     * Linhas adicionais do bloco de cálculo, impressas somente quando os grupos existem
     * @return array
     */
    protected function linhasAdicionaisCalculo()
    {
        $trib = $this->gInfTrib;
        $linhas = [];
        $vTornaIndiv = $this->getTagValue($trib, 'vTornaIndiv');
        if ($vTornaIndiv !== '') {
            $linhas[] = $this->linhaCampos([['VALOR DA TORNA', $this->numero($vTornaIndiv, 2), 1]]);
        }
        $compraGov = $trib->getElementsByTagName('gCompraGov')->item(0);
        if (!empty($compraGov)) {
            $linhas[] = $this->linhaCampos([
                [
                    'COMPRA GOVERNAMENTAL – ENTE',
                    $this->codigoDescricao('tpEnteGov', $this->getTagValue($compraGov, 'tpEnteGov')),
                    0.25,
                ],
                ['PERCENTUAL DE REDUÇÃO', $this->percentual($this->getTagValue($compraGov, 'pRedutor')), 0.25],
                [
                    'TIPO DE OPERAÇÃO COM O ENTE',
                    $this->codigoDescricao('tpOperGov', $this->getTagValue($compraGov, 'tpOperGov')),
                    0.50,
                ],
            ]);
        }
        $estorno = $trib->getElementsByTagName('gEstornoCred')->item(0);
        if (!empty($estorno)) {
            $linhas[] = $this->linhaCampos([
                ['ESTORNO DE CRÉDITO – IBS', $this->numero($this->getTagValue($estorno, 'vIBSEstCred'), 2), 0.5],
                ['ESTORNO DE CRÉDITO – CBS', $this->numero($this->getTagValue($estorno, 'vCBSEstCred'), 2), 0.5],
            ]);
        }
        //grupo incluído pela NT 2026.001 (U09a)
        $antecipado = $trib->getElementsByTagName('gInfPagAntecip')->item(0);
        if (!empty($antecipado)) {
            $linhas[] = $this->linhaCampos([
                [
                    'VALOR DO PAGAMENTO ANTECIPADO',
                    $this->moeda($this->getTagValue($antecipado, 'vPagAntecip')),
                    0.33,
                ],
                ['DATA DO PAGAMENTO ANTECIPADO', $this->data($this->getTagValue($antecipado, 'dtPagAntecip')), 0.33],
                ['CNPJ DO EMPREENDIMENTO', $this->cnpj($this->getTagValue($antecipado, 'CNPJempImob')), 0.34],
            ]);
        }
        return $linhas;
    }

    /**
     * Tabelas do bloco Pagamento inicialmente previsto, impressas após as informações da operação
     * @return array
     */
    protected function tabelasPagamento()
    {
        if (empty($this->pag)) {
            return [];
        }
        $tabelas = [];
        $linhas = [];
        foreach ($this->pag->getElementsByTagName('detPagImovel') as $det) {
            $linhas[] = [
                $det->getAttribute('nDetPag'),
                $this->codigoDescricao('tPag', $this->getTagValue($det, 'tPag')),
                $this->traco($this->getTagValue($det, 'xPag')),
                $this->moeda($this->getTagValue($det, 'vPag')),
            ];
        }
        if (!empty($linhas)) {
            $tabelas[] = $this->tabela('PAGAMENTO INICIALMENTE PREVISTO', [
                ['Nº', 0.06, 'C'],
                ['TIPO', 0.40, 'L'],
                ['DESCRIÇÃO', 0.34, 'L'],
                ['VALOR', 0.20, 'R'],
            ], $linhas);
        }
        $linhas = [];
        foreach ($this->pag->getElementsByTagName('detPagIncorpLote') as $det) {
            $linhas[] = [
                $det->getAttribute('nDetPag'),
                $this->getTagValue($det, 'tParcela'),
                $this->getTagValue($det, 'nParcela'),
                $this->traco($this->getTagValue($det, 'xParcela')),
            ];
        }
        if (!empty($linhas)) {
            $tabelas[] = $this->tabela('PAGAMENTO INICIALMENTE PREVISTO – PARCELAS', [
                ['Nº', 0.06, 'C'],
                ['TIPO DE PARCELAS', 0.20, 'L'],
                ['QUANTIDADE', 0.14, 'R'],
                ['OBSERVAÇÕES', 0.60, 'L'],
            ], $linhas);
        }
        return $tabelas;
    }

    /**
     * Linhas das listagens de transmitentes ou adquirentes, na ordem do número sequencial
     * @param \DOMNodeList $nodes
     * @param string $atributo nTransmit ou nAdquir
     * @param string $tagPercentual pTransIndiv ou pAquisicao
     * @return array
     */
    protected function linhasParticipantes($nodes, $atributo, $tagPercentual)
    {
        $participantes = [];
        foreach ($nodes as $node) {
            $participantes[] = $node;
        }
        usort($participantes, function ($a, $b) use ($atributo) {
            return (int) $a->getAttribute($atributo) - (int) $b->getAttribute($atributo);
        });
        $linhas = [];
        foreach ($participantes as $node) {
            $percentual = $this->getTagValue($node, $tagPercentual);
            //a proporção do transmitente só é apresentada no documento completo (tpNF=1)
            if ($tagPercentual === 'pTransIndiv' && $this->tpNF !== '1') {
                $percentual = '';
            }
            $indContrib = $this->getTagValue($node, 'indContrib');
            $linhas[] = [
                $node->getAttribute($atributo),
                $this->documento($node),
                $this->getTagValue($node, 'xNome'),
                $this->traco($this->percentual($percentual)),
                $this->traco(
                    $this->orientacao === 'L' ? $indContrib : $this->codigoDescricao('indContrib', $indContrib)
                ),
                $this->traco($this->simNao($this->getTagValue($node, 'indDeclarante'))),
            ];
        }
        return $linhas;
    }

    /**
     * Texto do quadro Informações complementares, com as mensagens do item 6.2
     * @return string
     */
    protected function textoInformacoesComplementares()
    {
        $partes = [];
        if ($this->tpAmb === '2') {
            $partes[] = 'EMITIDA EM AMBIENTE DE HOMOLOGAÇÃO – SEM VALOR FISCAL';
        }
        if ($this->tpEmis === '9') {
            $gCont = $this->ide->getElementsByTagName('gCont')->item(0);
            $partes[] = 'CONTINGÊNCIA OFF-LINE: ' . $this->juntar([
                $this->dataHora($this->getTagValue($gCont, 'dhCont')),
                $this->getTagValue($gCont, 'xJust'),
            ], self::SEPARADOR);
        }
        $chaves = $this->listaChaves('refNFeABI');
        if ($chaves !== '') {
            $partes[] = "NF-e ABI REFERENCIADA:\n" . $chaves;
        }
        //chaves de pagamento antecipado só quando tpPagAnt=2 (item 6.7)
        $chaves = $this->getTagValue($this->ide, 'tpPagAnt') === '2' ? $this->listaChaves('chNFePagAnt') : '';
        if ($chaves !== '') {
            $partes[] = "NF-e ABI DE PAGAMENTO ANTECIPADO:\n" . $chaves;
        }
        $torna = $this->textoImoveisTorna();
        if ($torna !== '') {
            $partes[] = $torna;
        }
        $partes[] = $this->getTagValue($this->infAdic, 'infCpl');
        if (!empty($this->infAdic)) {
            foreach ($this->infAdic->getElementsByTagName('obsCont') as $obs) {
                $partes[] = $obs->getAttribute('xCampo') . ': ' . $this->getTagValue($obs, 'xTexto');
            }
        }
        return $this->juntar($partes, "\n");
    }

    /**
     * Texto do quadro Reservado ao Fisco
     * @return string
     */
    protected function textoFisco()
    {
        if (empty($this->infAdic)) {
            return '';
        }
        $partes = [$this->getTagValue($this->infAdic, 'infAdFisco')];
        foreach ($this->infAdic->getElementsByTagName('obsFisco') as $obs) {
            $partes[] = $obs->getAttribute('xCampo') . ': ' . $this->getTagValue($obs, 'xTexto');
        }
        return $this->juntar($partes, "\n");
    }

    /**
     * Imóveis transmitidos junto com a torna, apresentados nas informações complementares
     * @return string
     */
    protected function textoImoveisTorna()
    {
        if (empty($this->infOper)) {
            return '';
        }
        $linhas = [];
        $n = 0;
        foreach ($this->infOper->getElementsByTagName('imovelTorna') as $imovel) {
            $ender = $imovel->getElementsByTagName('enderImovel')->item(0);
            $endereco = $this->juntar([
                $this->juntar([
                    $this->getTagValue($ender, 'xLgr'),
                    $this->getTagValue($ender, 'nro'),
                    $this->getTagValue($ender, 'xCpl'),
                ], ', '),
                $this->getTagValue($ender, 'xBairro'),
                $this->getTagValue($ender, 'xMun'),
                $this->getTagValue($ender, 'UF'),
                $this->cep($this->getTagValue($ender, 'CEP')),
            ], self::SEPARADOR);
            $linhas[] = (++$n) . ') Tipo: ' . $this->codigoDescricao('tipoImovel', $this->getTagValue($imovel, 'tipo'))
                . '; Espécie: ' . $this->codigoDescricao('espImovel', $this->getTagValue($imovel, 'espImovel'))
                . '; Matrícula: ' . $this->traco($this->getTagValue($imovel, 'matricTransc'))
                . '; Endereço: ' . $this->traco($endereco);
        }
        if (empty($linhas)) {
            return '';
        }
        return "IMÓVEIS TRANSMITIDOS COM A TORNA:\n" . implode("\n", $linhas);
    }

    /**
     * Chaves de acesso de uma tag, uma por linha, em 11 blocos de 4 caracteres
     * @param string $tag
     * @return string
     */
    protected function listaChaves($tag)
    {
        $chaves = [];
        foreach ($this->infNFeABI->getElementsByTagName($tag) as $node) {
            $chaves[] = $this->formatarChave(trim($node->nodeValue));
        }
        return implode("\n", $chaves);
    }

    /**
     * Conteúdo do campo Protocolo de autorização de uso
     * @return string
     */
    protected function protocolo()
    {
        if (!empty($this->infProt)) {
            return $this->juntar([
                $this->getTagValue($this->infProt, 'nProt'),
                $this->dataHora($this->getTagValue($this->infProt, 'dhRecbto')),
            ], self::SEPARADOR);
        }
        if ($this->tpEmis === '9') {
            return 'EMITIDA EM CONTINGÊNCIA OFF-LINE – PENDENTE DE AUTORIZAÇÃO';
        }
        return '';
    }

    /**
     * Itens da coluna do emitente no quadro de identificação
     * @param float $w
     * @return array
     */
    protected function itensEmitente($w)
    {
        $ender = $this->enderEmit;
        $linha1 = $this->juntar([
            $this->juntar([
                $this->getTagValue($ender, 'xLgr'),
                $this->getTagValue($ender, 'nro'),
                $this->getTagValue($ender, 'xCpl'),
            ], ', '),
            $this->getTagValue($ender, 'xBairro'),
        ], self::SEPARADOR);
        $cep = $this->cep($this->getTagValue($ender, 'CEP'));
        $linha2 = $this->juntar([
            $this->getTagValue($ender, 'xMun'),
            $this->getTagValue($ender, 'UF'),
            $cep !== '' ? 'CEP ' . $cep : '',
        ], self::SEPARADOR);
        $fone = $this->telefone($this->getTagValue($ender, 'fone'));
        $documento = $this->getTagValue($this->emit, 'CNPJ') !== ''
            ? 'CNPJ: ' . $this->documento($this->emit)
            : 'CPF: ' . $this->documento($this->emit);
        //mesmos tamanhos e centralização da identificação do emitente do DANFE da NF-e
        $itens = [
            ['IDENTIFICAÇÃO DO EMITENTE', $this->fonte(self::FONTE_ROTULO, 'I')],
            [$this->getTagValue($this->emit, 'xNome'), $this->fonte(12, 'B')],
            [$this->getTagValue($this->emit, 'xFant'), $this->fonte(8)],
            [$linha1, $this->fonte(8)],
            [$linha2, $this->fonte(8)],
            [$fone !== '' ? 'Fone: ' . $fone : '', $this->fonte(8)],
            [$documento, $this->fonte(8, 'B')],
        ];
        return $this->itensComLinhas($itens, $w, 'C');
    }

    /**
     * Itens da coluna central do quadro de identificação
     * @param string $folha
     * @param float $w
     * @return array
     */
    protected function itensTitulo($folha, $w)
    {
        $nNF = str_pad($this->getTagValue($this->ide, 'nNF'), 9, '0', STR_PAD_LEFT);
        $itens = [
            ['DANFE-ABI', $this->fonte(14, 'B')],
            ['Documento Auxiliar da Nota Fiscal Eletrônica de Alienação de Bens Imóveis', $this->fonte(8)],
            ['Nº ' . $this->formatField($nNF, '###.###.###'), $this->fonte(10, 'B')],
            ['SÉRIE ' . str_pad($this->getTagValue($this->ide, 'serie'), 3, '0', STR_PAD_LEFT), $this->fonte(10, 'B')],
            [$folha, $this->fonte(8, 'I')],
        ];
        return $this->itensComLinhas($itens, $w, 'C');
    }

    /**
     * Itens da coluna da chave de acesso: rótulo, chave e texto de consulta
     * @param float $w
     * @return array
     */
    protected function itensChave($w)
    {
        $chave = $this->formatarChave($this->chaveAcesso());
        //a chave é impressa em uma linha, com 8 pt como no DANFE da NF-e; a fonte só é reduzida até 7 pt
        $tamanho = 8;
        $this->pdf->setFont($this->fontePadrao, 'B', $tamanho);
        while ($tamanho > 7 && $this->pdf->getStringWidth($chave) > $w - 2) {
            $tamanho -= 0.5;
            $this->pdf->setFont($this->fontePadrao, 'B', $tamanho);
        }
        $consulta = 'Consulta de autenticidade no Portal da NF-e ABI, pela chave de acesso ou pela leitura do QR Code';
        $urlChave = $this->getTagValue($this->infNFeSupl, 'urlChave');
        $consulta .= $urlChave !== '' ? ', em ' . $urlChave : '.';
        return $this->itensComLinhas([
            ['CHAVE DE ACESSO', $this->fonte(self::FONTE_ROTULO), 'L'],
            [$chave, $this->fonte($tamanho, 'B')],
            //menor que o texto de consulta do DANFE da NF-e, que tem uma linha; aqui são três
            [$consulta, $this->fonte(self::FONTE_TEXTO)],
        ], $w, 'C');
    }

    /**
     * Altura da coluna da chave de acesso, incluindo o código de barras
     * @param float $w
     * @return float
     */
    protected function alturaChave($w)
    {
        $itens = $this->itensChave($w);
        return self::ALTURA_CODIGO_BARRAS + 3
            + 0.4 + $this->alturaItens([$itens[0], $itens[1]]) + 0.4
            + 0.4 + $this->alturaItens([$itens[2]]) + 0.6;
    }

    /**
     * Quebra o texto de cada item na largura da coluna, descartando os vazios
     * @param array $itens lista de [texto, fonte, alinhamento opcional]
     * @param float $w
     * @param string $alinhamento alinhamento dos itens que não informam o próprio
     * @return array lista de [linhas, fonte, alinhamento]
     */
    protected function itensComLinhas(array $itens, $w, $alinhamento)
    {
        $resultado = [];
        foreach ($itens as $item) {
            if (trim($item[0]) === '') {
                continue;
            }
            $resultado[] = [
                $this->quebrarLinhas($item[0], $w - 1.5, $item[1]),
                $item[1],
                isset($item[2]) ? $item[2] : $alinhamento,
                $w,
            ];
        }
        return $resultado;
    }

    /**
     * @param array $itens
     * @return float
     */
    protected function alturaItens(array $itens)
    {
        $h = 0;
        foreach ($itens as $item) {
            $h += count($item[0]) * $this->alturaLinha($item[1]['size']) + 0.3;
        }
        return $h;
    }

    /**
     * @param float $x
     * @param float $y
     * @param array $itens
     */
    protected function desenharItens($x, $y, array $itens)
    {
        foreach ($itens as $item) {
            $this->texto($x, $y, $item[3], implode("\n", $item[0]), $item[1], $item[2]);
            $y += count($item[0]) * $this->alturaLinha($item[1]['size']) + 0.3;
        }
    }

    /**
     * Larguras das três colunas do quadro superior da identificação
     * @return array
     */
    protected function largurasQuadro()
    {
        $fracoes = $this->orientacao === 'P' ? [0.40, 0.22] : [0.33, 0.25];
        $w1 = round($this->wPrint * $fracoes[0], 2);
        $w2 = round($this->wPrint * $fracoes[1], 2);
        return [$w1, $w2, $this->wPrint - $w1 - $w2];
    }

    /**
     * Largura reservada para a logomarca opcional na coluna do emitente
     * @param float $w1
     * @return float
     */
    protected function larguraLogo($w1)
    {
        if (empty($this->logomarca)) {
            return 0;
        }
        return min(round($w1 * 0.28, 2), 26);
    }

    /**
     * Monta um bloco de campos, que não é dividido entre folhas
     * @param string $titulo
     * @param array $linhas
     * @return array
     */
    protected function blocoCampos($titulo, array $linhas)
    {
        $alturas = [];
        foreach ($linhas as $linha) {
            $alturas[] = $linha['h'];
        }
        return [
            'tipo' => 'campos',
            'titulo' => $titulo,
            'linhas' => $linhas,
            'alturas' => $alturas,
            'hInicio' => self::ALTURA_TITULO_BLOCO,
            'h' => self::ALTURA_TITULO_BLOCO + array_sum($alturas),
        ];
    }

    /**
     * Monta as linhas de campos a partir de uma grade de [rótulo, fração, opções]
     * @param array $grade
     * @param array $valores valores indexados pelo rótulo
     * @return array
     */
    protected function gradeCampos(array $grade, array $valores)
    {
        $linhas = [];
        foreach ($grade as $linha) {
            $definicao = [];
            foreach ($linha as $celula) {
                $definicao[] = [$celula[0], $valores[$celula[0]], $celula[1], isset($celula[2]) ? $celula[2] : []];
            }
            $linhas[] = $this->linhaCampos($definicao);
        }
        return $linhas;
    }

    /**
     * Calcula a geometria de uma linha de campos
     * @param array $campos lista de [rótulo, valor, fração da largura, opções]
     * @return array
     */
    protected function linhaCampos(array $campos)
    {
        $celulas = [];
        $x = 0;
        $ultimo = count($campos) - 1;
        $linhasRotulo = 1;
        foreach ($campos as $i => $campo) {
            $w = $i === $ultimo ? $this->wPrint - $x : round($this->wPrint * $campo[2], 2);
            $opcoes = isset($campo[3]) ? $campo[3] : [];
            $valor = $this->traco($campo[1]);
            $fonte = $this->fonte($this->tamanhoQueCabe($valor, $w - 1.5), 'B');
            $celula = [
                'x' => $x,
                'w' => $w,
                'rotulo' => $this->quebrarLinhas($campo[0], $w - 1.5, $this->fonte(self::FONTE_ROTULO)),
                'valor' => $this->quebrarLinhas($valor, $w - 1.5, $fonte),
                'fonte' => $fonte,
                'alinhamento' => isset($opcoes['alinhamento'])
                    ? $opcoes['alinhamento']
                    : $this->alinhamentoValor($campo[0], $valor),
                'destaque' => !empty($opcoes['destaque']),
            ];
            $linhasRotulo = max($linhasRotulo, count($celula['rotulo']));
            $celulas[] = $celula;
            $x += $w;
        }
        //com rótulo e valor em uma linha, a caixa tem os 7 mm do DANFE da NF-e; rótulos e valores
        //quebrados aumentam a caixa sem reduzir o espaço entre o rótulo e o valor
        $espacoRotuloValor = self::ALTURA_CAMPO - self::BASE_VALOR
            - $this->alturaLinha(self::FONTE_ROTULO) - $this->alturaLinha(self::FONTE_CONTEUDO);
        $hRotulo = $linhasRotulo * $this->alturaLinha(self::FONTE_ROTULO);
        $h = self::ALTURA_CAMPO;
        foreach ($celulas as $celula) {
            $hValor = max(
                $this->alturaLinha(self::FONTE_CONTEUDO),
                count($celula['valor']) * $this->alturaLinha($celula['fonte']['size'])
            );
            $h = max($h, $hRotulo + $espacoRotuloValor + $hValor + self::BASE_VALOR);
        }
        return ['celulas' => $celulas, 'h' => $h];
    }

    /**
     * Tamanho do valor: 10 pt, reduzido até caber em uma linha, como faz o DANFE da NF-e,
     * mas nunca abaixo de 7 pt (NT 2026.001, item 6.1); abaixo disso o texto quebra linha
     * @param string $valor
     * @param float $largura
     * @return float
     */
    protected function tamanhoQueCabe($valor, $largura)
    {
        $convertido = $this->pdf->convertToIso($valor);
        $tamanho = self::FONTE_CONTEUDO;
        while ($tamanho > self::FONTE_MINIMA_CONTEUDO) {
            $this->pdf->setFont($this->fontePadrao, 'B', $tamanho);
            if ($this->pdf->getStringWidth($convertido) <= $largura) {
                break;
            }
            $tamanho -= 0.5;
        }
        return $tamanho;
    }

    /**
     * Alinhamento do valor, no padrão do DANFE da NF-e: valores numéricos à direita,
     * textos longos (nomes, logradouro, cartório, descrições) à esquerda e os demais,
     * inclusive o campo sem informação, centralizados
     * @param string $rotulo
     * @param string $valor
     * @return string
     */
    protected function alinhamentoValor($rotulo, $valor)
    {
        if ($valor === self::TRACO) {
            return 'C';
        }
        if (preg_match('/^(R\$ )?[0-9.]+,[0-9]{2,4}%?$/', $valor)) {
            return 'R';
        }
        return in_array($rotulo, self::ROTULOS_A_ESQUERDA, true) ? 'L' : 'C';
    }

    /**
     * Monta uma listagem; cada linha é mantida inteira na mesma folha
     * @param string $titulo
     * @param array $colunas lista de [rótulo, fração da largura, alinhamento]
     * @param array $linhas
     * @param array $grupos títulos sobre grupos de colunas, como [rótulo, fração]
     * @param bool $comGrade false para texto corrido, sem títulos de colunas nem linhas internas
     * @return array
     */
    protected function tabela($titulo, array $colunas, array $linhas, array $grupos = [], $comGrade = true)
    {
        $fonteRotulo = $this->fonte(self::FONTE_ROTULO);
        $fonteLinha = $this->fonte($comGrade ? self::FONTE_TABELA : self::FONTE_TEXTO);
        $x = 0;
        $ultima = count($colunas) - 1;
        $linhasRotulo = 1;
        foreach ($colunas as $i => $coluna) {
            $w = $i === $ultima ? $this->wPrint - $x : round($this->wPrint * $coluna[1], 2);
            $colunas[$i] = [
                'rotulo' => $this->quebrarLinhas($coluna[0], $w - 1.5, $fonteRotulo),
                'alinhamento' => $coluna[2],
                'x' => $x,
                'w' => $w,
            ];
            $linhasRotulo = max($linhasRotulo, count($colunas[$i]['rotulo']));
            $x += $w;
        }
        $hCabecalhoColunas = $comGrade ? 1.3 + $linhasRotulo * $this->alturaLinha(self::FONTE_ROTULO) : 0;
        $hGrupos = empty($grupos) ? 0 : 0.9 + $this->alturaLinha(self::FONTE_ROTULO);
        $celulas = [];
        $alturas = [];
        foreach ($linhas as $linha) {
            $quebradas = [];
            $maior = 1;
            foreach ($colunas as $i => $coluna) {
                $quebradas[$i] = $this->quebrarLinhas($linha[$i], $coluna['w'] - 1.5, $fonteLinha);
                $maior = max($maior, count($quebradas[$i]));
            }
            $celulas[] = $quebradas;
            $alturas[] = $comGrade
                ? 0.9 + $maior * $this->alturaLinha(self::FONTE_TABELA)
                : $maior * $this->alturaLinha(self::FONTE_TEXTO);
        }
        $hInicio = self::ALTURA_TITULO_BLOCO + $hGrupos + $hCabecalhoColunas + ($comGrade ? 0 : 1.6);
        return [
            'tipo' => 'tabela',
            'titulo' => $titulo,
            'colunas' => $colunas,
            'grupos' => $grupos,
            'comGrade' => $comGrade,
            'fonte' => $fonteLinha,
            'celulas' => $celulas,
            'alturas' => $alturas,
            'hGrupos' => $hGrupos,
            'hCabecalhoColunas' => $hCabecalhoColunas,
            'hInicio' => $hInicio,
            'h' => $hInicio + array_sum($alturas),
        ];
    }

    /**
     * Imprime as linhas de um bloco de campos que cabem na folha
     * @param float $y
     * @param array $bloco
     * @param array $indices
     * @param bool $continuacao
     */
    protected function desenharCampos($y, array $bloco, array $indices, $continuacao)
    {
        $y += $this->tituloBloco($y, $this->tituloContinuacao($bloco['titulo'], $continuacao));
        foreach ($indices as $i) {
            $this->desenharLinhaCampos($y, $bloco['linhas'][$i]);
            $y += $bloco['linhas'][$i]['h'];
        }
    }

    /**
     * Na continuação o título recebe "(CONTINUAÇÃO)" (item 6.5)
     * @param string $titulo
     * @param bool $continuacao
     * @return string
     */
    protected function tituloContinuacao($titulo, $continuacao)
    {
        if ($continuacao && substr($titulo, -strlen('(CONTINUAÇÃO)')) !== '(CONTINUAÇÃO)') {
            return $titulo . ' (CONTINUAÇÃO)';
        }
        return $titulo;
    }

    /**
     * Imprime uma linha de campos: rótulo pequeno no topo e valor em negrito abaixo
     * @param float $y
     * @param array $linha
     */
    protected function desenharLinhaCampos($y, array $linha)
    {
        foreach ($linha['celulas'] as $celula) {
            $x = $this->margesq + $celula['x'];
            $this->caixa($x, $y, $celula['w'], $linha['h'], $celula['destaque']);
            $rotulo = implode("\n", $celula['rotulo']);
            $this->texto($x, $y, $celula['w'], $rotulo, $this->fonte(self::FONTE_ROTULO));
            //valor alinhado pela base da caixa, como no DANFE da NF-e
            $hValor = count($celula['valor']) * $this->alturaLinha($celula['fonte']['size']);
            $this->texto(
                $x,
                $y + $linha['h'] - self::BASE_VALOR - $hValor,
                $celula['w'],
                implode("\n", $celula['valor']),
                $celula['fonte'],
                $celula['alinhamento']
            );
        }
    }

    /**
     * Imprime o trecho de uma listagem que cabe na folha
     * @param float $y
     * @param array $tabela
     * @param array $indices linhas impressas nesta folha
     * @param bool $continuacao
     */
    protected function desenharTabela($y, array $tabela, array $indices, $continuacao)
    {
        //na continuação a linha de títulos das colunas se repete
        $y += $this->tituloBloco($y, $this->tituloContinuacao($tabela['titulo'], $continuacao));
        $yInicio = $y;
        $x0 = $this->margesq;
        $fonteRotulo = $this->fonte(self::FONTE_ROTULO);
        if (!empty($tabela['grupos'])) {
            $x = $x0;
            foreach ($tabela['grupos'] as $grupo) {
                $w = round($this->wPrint * $grupo[1], 2);
                $this->pdf->setFillColor(self::CINZA_ESCURO, self::CINZA_ESCURO, self::CINZA_ESCURO);
                $this->pdf->rect($x, $y, $w, $tabela['hGrupos'], 'DF');
                $this->texto($x, $y + 0.15, $w, $grupo[0], $fonteRotulo);
                $x += $w;
            }
            $this->pdf->setFillColor(255, 255, 255);
            $y += $tabela['hGrupos'];
        }
        if ($tabela['comGrade']) {
            $this->pdf->setFillColor(self::CINZA, self::CINZA, self::CINZA);
            foreach ($tabela['colunas'] as $coluna) {
                $this->pdf->rect($x0 + $coluna['x'], $y, $coluna['w'], $tabela['hCabecalhoColunas'], 'DF');
                //títulos das colunas centralizados, como na listagem de produtos do DANFE da NF-e
                $rotulo = implode("\n", $coluna['rotulo']);
                $this->texto($x0 + $coluna['x'], $y + 0.15, $coluna['w'], $rotulo, $fonteRotulo, 'C');
            }
            $this->pdf->setFillColor(255, 255, 255);
            $y += $tabela['hCabecalhoColunas'];
        } else {
            $y += 0.8;
        }
        foreach ($indices as $i) {
            $h = $tabela['alturas'][$i];
            foreach ($tabela['colunas'] as $c => $coluna) {
                if ($tabela['comGrade']) {
                    $this->pdf->rect($x0 + $coluna['x'], $y, $coluna['w'], $h);
                }
                $conteudo = implode("\n", $tabela['celulas'][$i][$c]);
                $this->texto(
                    $x0 + $coluna['x'],
                    $y + ($tabela['comGrade'] ? -0.1 : 0),
                    $coluna['w'],
                    $conteudo,
                    $tabela['fonte'],
                    $conteudo === self::TRACO ? 'C' : $coluna['alinhamento']
                );
            }
            $y += $h;
        }
        if (!$tabela['comGrade']) {
            $this->pdf->rect($x0, $yInicio, $this->wPrint, $y - $yInicio + 0.8);
        }
    }

    /**
     * Imprime o título de um bloco, em negrito e acima da caixa
     * @param float $y
     * @param string $titulo
     * @return float altura ocupada
     */
    protected function tituloBloco($y, $titulo)
    {
        $this->pdf->textBox(
            $this->margesq,
            $y,
            $this->wPrint,
            self::ALTURA_TITULO_BLOCO,
            $titulo,
            $this->fonte(self::FONTE_TITULO_BLOCO, 'B'),
            'T',
            'L',
            false,
            '',
            false
        );
        return self::ALTURA_TITULO_BLOCO;
    }

    /**
     * Caixa de campo com cantos arredondados, como as do DANFE da NF-e
     * @param float $x
     * @param float $y
     * @param float $w
     * @param float $h
     * @param bool $destaque fundo cinza (ex.: valor total da NF-e ABI)
     */
    protected function caixa($x, $y, $w, $h, $destaque = false)
    {
        if ($destaque) {
            $this->pdf->setFillColor(self::CINZA, self::CINZA, self::CINZA);
        }
        $fonte = $this->fonte(self::FONTE_ROTULO);
        $this->pdf->textBox($x, $y, $w, $h, '', $fonte, 'T', 'L', true, '', true, 0, 0, $destaque);
        $this->pdf->setFillColor(255, 255, 255);
    }

    /**
     * Imprime texto já quebrado na largura da célula
     * @param float $x
     * @param float $y
     * @param float $w largura da célula
     * @param string $texto
     * @param array $fonte
     * @param string $alinhamento
     */
    protected function texto($x, $y, $w, $texto, array $fonte, $alinhamento = 'L')
    {
        if (trim($texto) === '') {
            return;
        }
        $this->pdf->textBox($x + 0.5, $y, $w - 1.5, 1, $texto, $fonte, 'T', $alinhamento, false, '', false);
    }

    /**
     * Quebra o texto em linhas que cabem na largura, sem reduzir a fonte
     * @param string $texto
     * @param float $largura
     * @param array $fonte
     * @return array
     */
    protected function quebrarLinhas($texto, $largura, array $fonte)
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return [''];
        }
        //mede com a mesma conversão que o textBox usa para imprimir
        $convertido = $this->pdf->convertToIso($texto);
        $this->pdf->setFont($fonte['font'], $fonte['style'], $fonte['size']);
        $this->pdf->wordWrap($convertido, $largura);
        $linhas = [];
        foreach (explode("\n", $convertido) as $linha) {
            $linhas[] = mb_convert_encoding($linha, 'UTF-8', 'Windows-1252');
        }
        return $linhas;
    }

    /**
     * Quantas linhas de texto cabem em um quadro do rodapé
     * @param float $h
     * @return int
     */
    protected function capacidadeLinhas($h)
    {
        return max(1, (int) floor(($h - $this->yConteudo() - 0.6) / $this->alturaLinha(self::FONTE_TEXTO)));
    }

    /**
     * Posição do conteúdo abaixo do rótulo de um quadro
     * @return float
     */
    protected function yConteudo()
    {
        return 0.8 + $this->alturaLinha(self::FONTE_ROTULO);
    }

    /**
     * Altura de uma linha de texto em milímetros
     * @param float $tamanho em pontos
     * @return float
     */
    protected function alturaLinha($tamanho)
    {
        return $tamanho * 25.4 / 72;
    }

    /**
     * @param float $tamanho
     * @param string $estilo
     * @return array
     */
    protected function fonte($tamanho, $estilo = '')
    {
        return ['font' => $this->fontePadrao, 'size' => $tamanho, 'style' => $estilo];
    }

    /**
     * Chave de acesso: atributo Id sem o literal NFeABI
     * @return string
     */
    protected function chaveAcesso()
    {
        return preg_replace('/^NFeABI/', '', $this->infNFeABI->getAttribute('Id'));
    }

    /**
     * @param string $chave
     * @return string chave em 11 blocos de 4 caracteres
     */
    protected function formatarChave($chave)
    {
        return implode(' ', str_split($chave, 4));
    }

    /**
     * Apresenta campos codificados como "código – descrição"
     * @param string $tabela
     * @param string $codigo
     * @return string
     */
    protected function codigoDescricao($tabela, $codigo)
    {
        if ($codigo === '') {
            return '';
        }
        if (!isset(self::TABELAS[$tabela][$codigo])) {
            return $codigo;
        }
        return $codigo . self::SEPARADOR . self::TABELAS[$tabela][$codigo];
    }

    /**
     * @param \DOMElement|null $node elemento com CNPJ ou CPF
     * @return string
     */
    protected function documento($node)
    {
        $cnpj = $this->getTagValue($node, 'CNPJ');
        if ($cnpj !== '') {
            return $this->cnpj($cnpj);
        }
        $cpf = $this->getTagValue($node, 'CPF');
        return $cpf === '' ? '' : $this->formatField($cpf, '###.###.###-##');
    }

    /**
     * CNPJ, admitindo caracteres alfanuméricos nas doze primeiras posições
     * @param string $cnpj
     * @return string
     */
    protected function cnpj($cnpj)
    {
        return $cnpj === '' ? '' : $this->formatField($cnpj, '##.###.###/####-##');
    }

    /**
     * @param string $cep
     * @return string
     */
    protected function cep($cep)
    {
        return $cep === '' ? '' : $this->formatField($cep, '#####-###');
    }

    /**
     * @param string $fone
     * @return string
     */
    protected function telefone($fone)
    {
        $numero = preg_replace('/\D/', '', $fone);
        if (strlen($numero) === 10) {
            return '(' . substr($numero, 0, 2) . ') ' . substr($numero, 2, 4) . '-' . substr($numero, 6);
        }
        if (strlen($numero) === 11) {
            return '(' . substr($numero, 0, 2) . ') ' . substr($numero, 2, 5) . '-' . substr($numero, 7);
        }
        return $fone;
    }

    /**
     * Alíquota efetiva quando há redução (gRed/pAliqEfet), senão a alíquota do grupo
     * @param \DOMElement|null $grupo
     * @param string $tag
     * @return string
     */
    protected function aliquota($grupo, $tag)
    {
        $efetiva = $this->getTagValue($grupo, 'pAliqEfet');
        return $this->percentual($efetiva !== '' ? $efetiva : $this->getTagValue($grupo, $tag));
    }

    /**
     * @param string $valor
     * @return string percentual com quatro casas decimais
     */
    protected function percentual($valor)
    {
        return $valor === '' ? '' : $this->numero($valor, 4) . '%';
    }

    /**
     * @param string|float $valor
     * @return string valor precedido de "R$"
     */
    protected function moeda($valor)
    {
        return $valor === '' ? '' : 'R$ ' . $this->numero($valor, 2);
    }

    /**
     * @param string|float $valor
     * @param int $casas
     * @return string
     */
    protected function numero($valor, $casas)
    {
        if ($valor === '') {
            return '';
        }
        return number_format((float) $valor, $casas, ',', '.');
    }

    /**
     * @param string $valor data e hora UTC do XML
     * @return string DD/MM/AAAA HH:MM:SS no horário informado no XML
     */
    protected function dataHora($valor)
    {
        $data = $this->toDateTime($valor);
        return $data ? $data->format('d/m/Y H:i:s') : '';
    }

    /**
     * @param string $valor AAAA-MM-DD
     * @return string DD/MM/AAAA
     */
    protected function data($valor)
    {
        return $valor === '' ? '' : $this->ymdTodmy(substr($valor, 0, 10));
    }

    /**
     * @param string $valor
     * @return string
     */
    protected function simNao($valor)
    {
        if ($valor === '1') {
            return 'Sim';
        }
        if ($valor === '0') {
            return 'Não';
        }
        return '';
    }

    /**
     * Campos sem conteúdo no XML são apresentados com o sinal "—" (item 6.1)
     * @param string $valor
     * @return string
     */
    protected function traco($valor)
    {
        return trim((string) $valor) === '' ? self::TRACO : $valor;
    }

    /**
     * Junta os valores não vazios
     * @param array $valores
     * @param string $separador
     * @return string
     */
    protected function juntar(array $valores, $separador)
    {
        $preenchidos = [];
        foreach ($valores as $valor) {
            $valor = trim((string) $valor);
            if ($valor !== '') {
                $preenchidos[] = $valor;
            }
        }
        return implode($separador, $preenchidos);
    }
}
