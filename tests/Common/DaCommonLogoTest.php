<?php

namespace NFePHP\DA\Tests\Common;

use NFePHP\DA\Common\DaCommon;
use PHPUnit\Framework\TestCase;

class DaCommonLogoTest extends TestCase
{
    /**
     * O logo PNG é convertido em JPEG, que não tem transparência: o fundo
     * transparente deve sair branco, não preto
     */
    public function test_logo_png_transparente_sai_com_fundo_branco(): void
    {
        $img = imagecreatetruecolor(300, 100);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagefilledrectangle($img, 100, 30, 199, 69, imagecolorallocate($img, 20, 40, 130));
        ob_start();
        imagepng($img);
        $png = ob_get_clean();

        $da = new class extends DaCommon {
            public function logo()
            {
                return $this->logomarca;
            }
        };
        $da->logoParameters('data://text/plain;base64,' . base64_encode($png));
        $jpg = imagecreatefromstring(base64_decode(substr($da->logo(), strlen('data://text/plain;base64,'))));

        $fundo = imagecolorsforindex($jpg, imagecolorat($jpg, 5, 5));
        $this->assertGreaterThan(245, min($fundo['red'], $fundo['green'], $fundo['blue']));
        $desenho = imagecolorsforindex($jpg, imagecolorat($jpg, 150, 50));
        $this->assertLessThan(60, $desenho['red']);
    }
}
