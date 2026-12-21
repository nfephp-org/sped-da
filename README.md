# sped-da

Classes para geração dos documentos auxiliares usados pelos padrões Sped

> Serão retirados das classes todos os recursos considerados como não "pertencentes" ao escopo das mesmas e não serão mais aceitas inclusões de métodos referentes a particularidades de qualquer sistema.
> Deve-se ter em mente que esses documentos auxiliares (Danfe, Dacte e Damdfe) têm como ÚNICO propósito acompanhar a mercadoria durante o seu transporte, e não têm a intenção de serem usados como FONTE de informações administrativas ou operacionais. Para essas funções o XML é mais apropriado.
> Estas classes deverão observar o quanto possível as orientações da SEFAZ.
> Estas classes devem ser e permanecer tão genéricas e simples quanto possível.
> Se você necessita que o DANFE ou qualquer outro documento seja diferente em termos de recursos dos disponíveis aqui, CRIE o seu próprio gerador de PDF.

![PHP Supported Version][ico-php]
![Actions](https://github.com/nfephp-org/sped-da/actions/workflows/ci.yml/badge.svg)
[![Latest Version on Packagist][ico-version]][link-packagist]
[![License][ico-license]][link-packagist]
[![Total Downloads][ico-downloads]][link-downloads]

[![Issues][ico-issues]][link-issues]
[![Forks][ico-forks]][link-forks]
[![Stars][ico-stars]][link-stars]


# Orientação

Abaixo seguem as orientações gerais para desenvolvedores que desejarem contribuir para a construção e melhoria dos códigos.

## Estrutura das classes

O pacote requer PHP >= 7.4 e gera os documentos auxiliares em PDF a partir do XML do documento. As classes disponíveis em `src/` são:

| Documento | Classe |
| --- | --- |
| DANFE (NF-e) | `NFePHP\DA\NFe\Danfe` |
| DANFE no leiaute da Reforma Tributária do Consumo | `NFePHP\DA\NFe\DanfeRtc` |
| DANFE Simplificado | `NFePHP\DA\NFe\DanfeSimples` |
| DANFE Simplificado para varejo | `NFePHP\DA\NFe\DanfeVarejo` |
| DANFE em etiqueta | `NFePHP\DA\NFe\DanfeEtiqueta` |
| DANFE NFC-e | `NFePHP\DA\NFe\Danfce` |
| Eventos da NF-e (inclusive CC-e) | `NFePHP\DA\NFe\Daevento` |
| DACTE (CT-e) | `NFePHP\DA\CTe\Dacte` |
| DACTE OS (CT-e OS) | `NFePHP\DA\CTe\DacteOS` |
| Eventos do CT-e | `NFePHP\DA\CTe\Daevento` |
| DAMDFE (MDF-e) | `NFePHP\DA\MDFe\Damdfe` |
| Eventos do MDF-e | `NFePHP\DA\MDFe\Daevento` |
| DABPE (BP-e) | `NFePHP\DA\BPe\Dabpe` |
| DANFSe (NFS-e) | `NFePHP\DA\NFSe\Danfse` |

## DanfeRtc

Leiaute da NT 2026.010 v1.00 (Reforma Tributária do Consumo), em retrato ou em paisagem. A classe `NFePHP\DA\NFe\Danfe` permanece com o leiaute atual; a `DanfeRtc` desenha com o `DanfeRtcPdf` (texto afastado da borda), trocado em `Danfe::novoPdf()`. A orientação segue o `tpImp` do XML (2 = paisagem) e pode ser definida com `printParameters('L', ...)`.

```php
$danfe = new \NFePHP\DA\NFe\DanfeRtc($xml);
$danfe->printParameters('L'); // opcional: paisagem
$pdf = $danfe->render();
```

Só é impresso o que existe no XML (NT 2026.010, item 4.4): os totais condicionados (FCP, DIFAL, ICMS monofásico, IBS/CBS monofásicos) entram apenas com valor maior que zero, e cada item mostra só as linhas de base, alíquota e valor dos tributos que tem.

- Itens: rótulo em cada valor (`ICMS 63,00 / CBS 4,50`), na ordem do modelo da NT; pares que não cabem na coluna vão um por linha.
- Monofasia (CST 620): padrão, retenção e retido anteriormente, ad valorem (R$ e %) e ad rem (quantidade e R$ por unidade tributável).
- O quadro "Tipo de regime de apuração do IBS e da CBS" fica reservado até a tag ser publicada.

## DANFE NFC-e em HTML

`NFePHP\DA\NFe\DanfceHtml` oferece renderização HTML opcional, reutilizando o XML e
as configurações de `Danfce`. `Danfce::render()` permanece em PDF. Consulte o
[uso e as limitações](docs/Danfce.md#renderização-em-html) e o
[exemplo](examples/nfe/danfce_html.php).

## Contribuindo
Este é um projeto totalmente *OpenSource*, para usá-lo e modificá-lo você não paga absolutamente nada. Porém para continuarmos a mantê-lo é necessário que alguma contribuição seja feita, seja auxiliando na codificação, na documentação ou na realização de testes e identificação de falhas e BUGs.

Para dúvidas e discussões, use o [grupo do Google do NFePHP](https://groups.google.com/g/nfephp).

**Este pacote está listado no [Packagist](https://packagist.org/) e foi desenvolvido para uso do [Composer](https://getcomposer.org/), portanto não será explicitada nenhuma alternativa de instalação.**

Instale com:
```bash
composer require nfephp-org/sped-da
```
Ou alterando o composer.json do seu aplicativo e inserindo:
```json
"require": {
    "nfephp-org/sped-da" : "^1.2"
}
```

## Forma de uso

- [DANFE](docs/Danfe.md)
- [DANFSe](docs/Danfse.md)

## Log de mudanças e versões
Acompanhe o [CHANGELOG](CHANGELOG.md) para maiores informações sobre as alterações recentes.

## Testing

Todos os testes são desenvolvidos para operar com o PHPUnit:

```bash
composer install
composer test
```

## Security

Caso você encontre algum problema relativo a segurança, não abra um ISSUE público: abra um [Security Advisory](https://github.com/nfephp-org/sped-da/security/advisories) no GitHub ou contate os mantenedores do pacote.

## Credits

Roberto L. Machado (owner and developer)
Newton Pasqualini Filho (DANFE Simplificado)
[All Contributors](https://github.com/nfephp-org/sped-da/graphs/contributors)

## License

Este pacote está disponibilizado sob LGPL-3.0-or-later, GPL-3.0-or-later ou MIT. Leia o [Arquivo de Licença](LICENSE) para maiores informações.

[ico-php]: https://img.shields.io/packagist/php-v/nfephp-org/sped-da
[ico-stars]: https://img.shields.io/github/stars/nfephp-org/sped-da.svg?style=flat-square
[ico-forks]: https://img.shields.io/github/forks/nfephp-org/sped-da.svg?style=flat-square
[ico-issues]: https://img.shields.io/github/issues/nfephp-org/sped-da.svg?style=flat-square
[ico-downloads]: https://img.shields.io/packagist/dt/nfephp-org/sped-da.svg?style=flat-square
[ico-version]: https://img.shields.io/packagist/v/nfephp-org/sped-da.svg?style=flat-square
[ico-license]: https://poser.pugx.org/nfephp-org/sped-da/license.svg?style=flat-square


[link-packagist]: https://packagist.org/packages/nfephp-org/sped-da
[link-downloads]: https://packagist.org/packages/nfephp-org/sped-da
[link-author]: https://github.com/nfephp-org
[link-issues]: https://github.com/nfephp-org/sped-da/issues
[link-forks]: https://github.com/nfephp-org/sped-da/network
[link-stars]: https://github.com/nfephp-org/sped-da/stargazers
