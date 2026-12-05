<?php

require_once __DIR__ . '/../../bootstrap.php';

use NFePHP\DA\NFe\DanfceHtml;

$xml = file_get_contents(__DIR__ . '/fixtures/NFCeHom2.xml');
$danfce = new DanfceHtml($xml);
$danfce->setPaperWidth(80);
$danfce->setMargins(2);
$danfce->setFont('arial');

header('Content-Type: text/html; charset=UTF-8');
echo $danfce->render();
