# DaNFCe

## Renderização em HTML

`DanfceHtml` é um adaptador opcional de `Danfce`. Reutiliza o carregamento do XML,
os setters e o estado de cancelamento da classe existente. A classe `Danfce`
continua retornando PDF; nenhum comportamento dela foi alterado.

```php
use NFePHP\DA\NFe\DanfceHtml;

$danfce = new DanfceHtml($xml);
$danfce->setPaperWidth(80); // mínimo de 58 mm, como em Danfce
$danfce->setMargins(2);
$danfce->setFont('arial');

header('Content-Type: text/html; charset=UTF-8');
echo $danfce->render();
```

O retorno é um documento HTML completo, em UTF-8, com CSS restrito à classe
`.danfce-html`, logomarca opcional e QR Code em PNG embutido. Não há JavaScript,
recursos externos, motor de templates ou dependências adicionais. O argumento
opcional de logomarca aceita o mesmo caminho local/data stream usado por `Danfce`.
Veja [o exemplo](../examples/nfe/danfce_html.php).

Os valores vêm do XML, sem recalcular a venda. O detalhamento inclui código,
descrição, quantidade, unidade, valor unitário, ajustes e total; os demais blocos
incluem pagamentos/troco, consulta/chave, consumidor/entrega, protocolo, avisos e
informações fiscais/complementares. Textos do XML, conteúdo adicional e créditos
são escapados como texto, sem interpretar HTML.

O QR Code codifica a URL original do XML, sem recriar hash, assinatura ou CSC.
Não faz requisições à SEFAZ. URL de QR ausente ou sem HTTP(S) lança
`InvalidArgumentException`, para não omitir silenciosamente esse componente.
O endereço de consulta é exibido como texto se não puder formar um link HTTP(S).
As datas preservam o offset informado no XML. Documentos com DTD não são
renderizados em HTML, independentemente da codificação.

São respeitados `setPrintResume`, `setAsCanceled`, `setViaEstabelecimento`,
`setOffLineDoublePrint`, `setExtraContent` e `creditsIntegratorFooter`.
A contingência offline sem protocolo mantém as duas vias habilitadas por padrão.
Renderizar repetidamente não muda a via escolhida no objeto.

O HTML é uma alternativa ao leiaute PDF, não uma conversão pixel a pixel. A
paginação depende do navegador. Na impressão, use papel compatível, escala 100%
e desative cabeçalhos/rodapés do navegador. Confira a leitura do QR Code e as
exigências particulares da UF antes de usar em produção. O adaptador não valida
assinatura, autorização ou schema do XML; essas verificações continuam a cargo
da aplicação emissora.

### Exemplo de saída

Captura do adaptador executado em Chromium com a fixture sintética
`tests/fixtures/xml/nfce_html.xml`, em largura de 58 mm. Não contém dados de
contribuintes reais e não comprova impressão física.

![Uso e saída do adaptador HTML](assets/danfce-html-preview.png)
