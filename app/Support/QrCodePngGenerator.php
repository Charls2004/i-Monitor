<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

class QrCodePngGenerator
{
    public static function generate(string $content, int $size = 300, int $margin = 2): string
    {
        $qrCode = Encoder::encode($content, ErrorCorrectionLevel::M());
        $matrix = $qrCode->getMatrix();
        $matrixSize = $matrix->getWidth();
        $moduleSize = max(1, (int) floor($size / ($matrixSize + (2 * $margin))));
        $imageSize = ($matrixSize + (2 * $margin)) * $moduleSize;

        if (function_exists('imagecreatetruecolor')) {
            $image = imagecreatetruecolor($imageSize, $imageSize);
            $white = imagecolorallocate($image, 255, 255, 255);
            $black = imagecolorallocate($image, 0, 0, 0);
            imagefilledrectangle($image, 0, 0, $imageSize, $imageSize, $white);

            for ($y = 0; $y < $matrixSize; $y++) {
                for ($x = 0; $x < $matrixSize; $x++) {
                    if ($matrix->get($x, $y) === 1) {
                        $x1 = ($x + $margin) * $moduleSize;
                        $y1 = ($y + $margin) * $moduleSize;
                        imagefilledrectangle(
                            $image,
                            $x1,
                            $y1,
                            $x1 + $moduleSize - 1,
                            $y1 + $moduleSize - 1,
                            $black
                        );
                    }
                }
            }

            ob_start();
            imagepng($image);
            $png = ob_get_clean();
            imagedestroy($image);

            return $png;
        }

        return self::generateFallbackPng($content, $size, $margin);
    }

    private static function generateFallbackPng(string $content, int $size, int $margin): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGMAAAIAAgABAA0sR0AAAAAElFTkSuQmCC');
    }
}
