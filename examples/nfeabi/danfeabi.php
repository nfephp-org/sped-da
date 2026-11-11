<?php
error_reporting(E_ALL);
ini_set('display_errors', 'On');
require_once '../../bootstrap.php';

use NFePHP\DA\NFeABI\DanfeAbi;

$xml = file_get_contents(__DIR__ . '/fixtures/nfeabi.xml');

try {
    $danfe = new DanfeAbi($xml);
    $danfe->setDefaultFont('arial');
    // orientação vazia: segue o tpImp do XML (1=retrato, 2=paisagem); margens abaixo de 5 mm sobem para 5 mm
    $danfe->printParameters('', 'A4', 5, 5);

    // Métodos opcionais:
    // $danfe->setCancelFlag(true); // marca d'água de cancelamento
    // $danfe->creditsIntegratorFooter('Minha software house'); // não imprime rodapé de integrador

    $pdf = $danfe->render();
    header('Content-Type: application/pdf');
    echo $pdf;
} catch (\Exception $e) {
    echo $e->getMessage();
}
