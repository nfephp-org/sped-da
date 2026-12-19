# Changelog

All Notable changes to `sped-da` will be documented in this file.

Todas as atualizações a partir de 30/05/206 devem observar os principios [Mantendo o CHANGELOG](http://keepachangelog.com/).

## 0.3.0-dev - 

### Added
- `DanfeSimplificadoTipo2`: DANFE Simplificado Tipo 2 (tpImp=6) conforme NT 2026.003 v1.00 — 9 divisões, Divisão III-A (IBS/CBS/IS), QR Code ≥25 mm, contingência offline com 2ª via "Via do Estabelecimento". Issue #668.
- `DanfeRtc`: DANFE retrato no leiaute da NT 2026.010 (IBS, CBS e IS), com campos condicionados, monofasia e grade de itens do modelo.
- Geração local do DANFSe v2.0 nacional conforme NT 008, com QR Code, blocos de identificação, tributação, totalizadores, informações complementares, marcas d'água de cancelamento/substituição e canhoto opcional.

### Deprecated
- Nothing

### Fixed
- `Danfe`: a altura do quadro de dados adicionais passa a considerar o texto do "Reservado ao Fisco" (infAdFisco e aviso de contingência), que vazava do quadro quando era maior que as informações complementares.

### Removed
- Nothing

### Security
- Nothing
