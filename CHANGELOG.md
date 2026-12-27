# Changelog

All Notable changes to `sped-da` will be documented in this file.

Todas as atualizações a partir de 30/05/206 devem observar os principios [Mantendo o CHANGELOG](http://keepachangelog.com/).

## [Unreleased]

### Fixed
- `NFSe\Danfse`: o quadro "Descrição do Serviço" cresce com o texto e não sobrepõe mais o quadro do ISSQN; o que não cabe na folha é cortado com aviso (corrige #718).

## [1.2.1] - 2026-12-19

### Fixed
- `Danfce`: inclui o `vOutro` no bloco de totais, na linha "Adicionais R$" (#682 @michel-silva).
- `Damdfe`: o modal aquaviário volta a imprimir o Peso Total, e os modais não rodoviários não geram mais o aviso de `$this->condutor->length` nulo (#723, corrige #721).
- `DacteOS`: não quebra quando o grupo opcional `infTribFed` está ausente (#699 @alexnogueirasilva, corrige #698).
- `Daevento` (NF-e): não repete o texto "De acordo com as determinações legais vigentes..." no lugar do destinatário quando o evento não tem `CNPJDest` nem `CPFDest` (#724, corrige #496).
- `Danfe` e `DanfeRtc`: o campo QUANTIDADE dos volumes imprime `0` quando o XML traz `<qVol>0</qVol>`, e continua em branco quando não há `<vol>` ou `<qVol>` (#725, corrige #651).

### Changed
- README atualizado com as classes atuais, a instalação, os badges e a `DanfeRtc` (#722).

## [1.2.0] - 2026-12-16

### Added
- `DanfeRtc`: DANFE da Reforma Tributária no leiaute da NT 2026.010 v1.00 (IBS, CBS e IS), nos formatos retrato e paisagem, com campos condicionados, monofasia e grade de itens do modelo (#686 @robsonrrr, #697 @dynne).

### Fixed
- `DanfeRtc`: a coluna CST do item volta a mostrar o CST do ICMS (#709 @rabraga).
- `DanfeRtc`: o valor unitário sai com as mesmas casas decimais da Danfe clássica (#711 @darc591).
- `Danfe`: o quadro do ISSQN é reservado na altura real da folha 1 (#705 @phelipealves).
- `Danfe`: a altura do quadro de dados adicionais passa a considerar o texto do "Reservado ao Fisco" (infAdFisco e aviso de contingência), que vazava do quadro quando era maior que as informações complementares (#708 @LuisCavalari).
- `DanfeSimples`: imprime o CEP do destinatário quando não há local de entrega (#703 @admin-zeit).
- `Damdfe`: não quebra quando `infSeg`, `nApol` e `nCompra` estão ausentes (#719).
- `Damdfe`: veículo e reboques lado a lado, sem o vale-pedágio por cima dos reboques.
- `toDateTime`: data vazia não vira mais a hora atual (#696 @dynne).
- PHP 8.4: corrige a deprecação de parâmetros implicitamente nulos (#689 @SouViniVieira).

### Changed
- CI: `setup-php` atualizado (GHSA-5wxr-w449-57cm) e `actions/checkout` v4 (#720).

## [1.1.7] - 2026-10-26

### Added
- Geração local do DANFSe v2.0 nacional conforme NT 008, com QR Code, blocos de identificação, tributação, totalizadores, informações complementares, marcas d'água de cancelamento/substituição e canhoto opcional.
