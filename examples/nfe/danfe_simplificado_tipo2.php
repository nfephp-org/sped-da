<?php
error_reporting(E_ALL);
ini_set('display_errors', 'On');
require_once '../../bootstrap.php';

use NFePHP\DA\NFe\DanfeSimplificadoTipo2;

/**
 * Exemplo — DANFE Simplificado Tipo 2 (NT 2026.003 / tpImp=6).
 *
 * Uso CLI:
 *   php examples/nfe/danfe_simplificado_tipo2.php
 *   php examples/nfe/danfe_simplificado_tipo2.php contingencia
 *   php examples/nfe/danfe_simplificado_tipo2.php classico
 */
try {
    $mode = $argv[1] ?? 'rtc';
    $map = [
        'rtc' => 'nfe_danfe_simplificado_tipo2.xml',
        'contingencia' => 'nfe_danfe_simplificado_tipo2_contingencia.xml',
        'classico' => 'nfe_danfe_simplificado_tipo2_classico.xml',
    ];
    $file = $map[$mode] ?? $map['rtc'];
    $fixture = __DIR__ . '/fixtures/' . $file;
    $docxml = file_get_contents($fixture);

    $danfe = new DanfeSimplificadoTipo2($docxml);
    $danfe->debugMode(false);
    $danfe->setPaperWidth(80);
    $danfe->setMargins(2);
    $danfe->setFont('arial');
    $danfe->setOffLineDoublePrint(true);
    $danfe->creditsIntegratorFooter('NFePHP - https://github.com/nfephp-org/sped-da');
    $pdf = $danfe->render();

    if (PHP_SAPI === 'cli') {
        $outDir = __DIR__ . '/../../tests/fixtures/pdf';
        if (!is_dir($outDir)) {
            mkdir($outDir, 0777, true);
        }
        $out = $outDir . '/danfe_simplificado_tipo2_' . $mode . '.pdf';
        file_put_contents($out, $pdf);
        echo "PDF gerado: {$out} (" . strlen($pdf) . " bytes)\n";
    } else {
        header('Content-Type: application/pdf');
        echo $pdf;
    }
} catch (\Exception $e) {
    echo $e->getMessage(), PHP_EOL;
    exit(1);
}
