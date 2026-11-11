# DANFE-ABI

O **D**ocumento **A**uxiliar da **N**ota **F**iscal **E**letrônica de **A**lienação de **B**ens **I**móveis é a representação gráfica da NF-e ABI (modelo 77). A classe `NFePHP\DA\NFeABI\DanfeAbi` gera o PDF conforme o capítulo 6 da **NT 2026.001 v1.00**, nos formatos retrato e paisagem.

## Class DanfeAbi

### function __construct()

Recebe o XML da NF-e ABI, com ou sem o grupo `nfeabiProc`.

```php
$danfe = new DanfeAbi($xml);
```

Lança `\Exception` se o XML for inválido ou não for NF-e ABI modelo 77.

### function printParameters()

Herdado de `DaCommon`.

```php
$danfe->printParameters('', 'A4', 5, 5);
```

- **Orientação** vazia segue `ide/tpImp`: `1` retrato, `2` paisagem. `'P'` ou `'L'` forçam a orientação.
- **Papel**: sempre A4, como exige a NT.
- **Margens** abaixo de 5 mm sobem para 5 mm (NT, item 6.1).

### function render()

Gera e retorna o PDF.

```php
$pdf = $danfe->render();
```

Lança `\Exception` quando a NT não admite DANFE-ABI:

- `tpImp=0` (sem geração de DANFE);
- `tpNF=2` (NF-e ABI de transição, item 6.8).

## Métodos opcionais

Todos herdados de `DaCommon`, com o mesmo comportamento dos demais documentos.

```php
$danfe->setDefaultFont('arial');            // padrão times; aceita times, arial e helvetica
$danfe->setCancelFlag(true);                // marca d'água "NF-e ABI CANCELADA"
$danfe->logoParameters($logo);              // logomarca no bloco do emitente (opcional; os modelos da NT não têm)
$danfe->creditsIntegratorFooter('...');     // sem efeito: o rodapé é o bloco Dados adicionais da NT
```

## Padrão visual

Segue o DANFE da NF-e (`Danfe`) desta biblioteca:

- caixas de campo com cantos arredondados;
- caixa de 7 mm, com rótulo em 6 pt no topo e valor em 10 pt negrito, alinhado 0,5 mm acima da base, deixando o mesmo espaço entre rótulo e valor do `Danfe`. Um valor longo tem a fonte reduzida até caber em uma linha, como faz o `Danfe`, mas nunca abaixo de 7 pt (mínimo da NT); abaixo disso quebra a linha;
- alinhamento do valor:
  - dinheiro, área e percentuais à direita;
  - nomes, logradouro, cartório e descrições à esquerda;
  - códigos, datas, documentos e o campo sem informação ("—") centralizados;
- títulos de bloco em 7 pt negrito; rótulos do rodapé em negrito;
- a folha começa direto no quadro do emitente, sem o título "IDENTIFICAÇÃO DA NF-E ABI", que no modelo da NT só nomeia o bloco;
- cabeçalho no mesmo desenho: emitente centralizado (nome em 12 pt), "DANFE-ABI" em 14 pt, Nº e série em 10 pt negrito, folha em itálico e chave em 8 pt negrito. O texto de consulta sai em 7 pt (no `Danfe` é 8 pt), porque aqui ocupa três linhas.

Onde a NT pede algo próprio (cinza no cabeçalho das listagens e no valor total, transmitentes e adquirentes lado a lado na paisagem), vale a NT.

## O que a classe segue da NT 2026.001

- Ordem dos blocos: Identificação, Transmitentes, Adquirentes, Imóvel, Operação, Pagamento inicialmente previsto, Cálculo do IBS e da CBS, Dados adicionais.
- Na paisagem, transmitentes e adquirentes saem lado a lado e o contribuinte IBS/CBS sai só com o código.
- Títulos com no mínimo 5 pt e conteúdo com no mínimo 7 pt. O texto quebra em várias linhas, sem reduzir a fonte.
- Formatos:
  - valores `9.999,99`, com `R$` nos totais;
  - percentuais com 4 casas;
  - datas `DD/MM/AAAA` e data/hora `DD/MM/AAAA HH:MM:SS`;
  - CNPJ alfanumérico `12.ABC.345/01DE-35`;
  - campos codificados como `código – descrição`;
  - campo vazio como `—`.
- Chave em 11 blocos de 4 caracteres e Code 128 com 10 mm de altura e no máximo 80 mm de largura.
- QR Code com o conteúdo integral de `qrCode`, correção M e margem livre de 4 módulos. Tamanho do símbolo: 25 mm na emissão normal, 35 mm em contingência e 40 mm acima de 600 caracteres. Abaixo dele vai `urlChave`.
- Mensagens obrigatórias:
  - homologação, em Informações complementares;
  - contingência off-line (`tpEmis=9`), no campo do protocolo, com `dhCont` e `xJust` em Informações complementares.
- Mais de uma folha:
  - cabeçalho e rodapé repetidos, com "FOLHA n/t";
  - listagens continuadas com "(CONTINUAÇÃO)" e "CONTINUA NA FOLHA n/t";
  - blocos e linhas nunca divididos entre folhas; só um bloco maior que a folha inteira (ex.: dezenas de corretores) é dividido por linha, com "(CONTINUAÇÃO)";
  - Informações complementares e Reservado ao Fisco longos continuam no corpo da última folha.
- Campos da NT que ainda não existem no XSD 1.00 (`tpPagAnt`, `gPagAntecipado`, `nRIP`, `CNO`, `gInfPagAntecip`):
  - nas células fixas do modelo, saem `—` quando ausentes;
  - nas linhas condicionais, só aparecem quando a tag existe.
- Documento sem protocolo e fora de contingência: marca d'água "NF-e ABI NÃO AUTORIZADA".

## Exemplo

Ver [examples/nfeabi/danfeabi.php](../examples/nfeabi/danfeabi.php).
