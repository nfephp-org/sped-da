# Changelog

All Notable changes to `sped-da` will be documented in this file.

Todas as atualizações a partir de 30/05/206 devem observar os principios [Mantendo o CHANGELOG](http://keepachangelog.com/).

## 0.3.0-dev - 

### Added
- Geração local do DANFSe v2.0 nacional conforme NT 008, com QR Code, blocos de identificação, tributação, totalizadores, informações complementares, marcas d'água de cancelamento/substituição e canhoto opcional.
- DANFE-ABI (NF-e de Alienação de Bens Imóveis, modelo 77) conforme o capítulo 6 da NT 2026.001 v1.00, em retrato e paisagem, com impressão em mais de uma folha.

### Deprecated
- Nothing

### Fixed
- Travessão e meia-risca saíam como "?" nas caixas de texto: o texto passa a ser convertido para Windows-1252, a codificação das fontes do FPDF.

### Removed
- Nothing

### Security
- Nothing
