<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

class QrCodePngGenerator
{
    public static function generate(string $content, int $size = 300, int $margin = 2, ?string $label = null): string
    {
        $qrCode = Encoder::encode($content, ErrorCorrectionLevel::M());
        $matrix = $qrCode->getMatrix();
        $matrixSize = $matrix->getWidth();
        $moduleSize = max(1, (int) floor($size / ($matrixSize + (2 * $margin))));
        $imageSize = ($matrixSize + (2 * $margin)) * $moduleSize;

        if (function_exists('imagecreatetruecolor')) {
            $labelHeight = $label === null ? 0 : (int) round($imageSize / 6);
            $height = $imageSize + $labelHeight;
            $image = imagecreatetruecolor($imageSize, $height);
            $white = imagecolorallocate($image, 255, 255, 255);
            $black = imagecolorallocate($image, 0, 0, 0);
            imagefill($image, 0, 0, $white);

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

            if ($label !== null && $label !== '') {
                $font = 5;
                $textWidth = imagefontwidth($font) * strlen($label);
                $textHeight = imagefontheight($font);
                $text = imagecreatetruecolor($textWidth, $textHeight);
                imagefill($text, 0, 0, $white);
                imagestring($text, $font, 0, 0, $label, $black);

                $scale = min($imageSize * 0.9 / $textWidth, $labelHeight / 2 / $textHeight);
                $width = max(1, (int) floor($textWidth * $scale));
                $height = max(1, (int) floor($textHeight * $scale));
                imagecopyresampled(
                    $image, $text, intdiv($imageSize - $width, 2),
                    $imageSize + intdiv($labelHeight - $height, 2),
                    0, 0, $width, $height, $textWidth, $textHeight
                );
                imagedestroy($text);
            }

            imageresolution($image, 300);
            ob_start();
            imagepng($image);
            $png = ob_get_clean();
            imagedestroy($image);

            return $png;
        }

        throw new \RuntimeException('The PHP GD extension is required to generate QR code PNGs.');
    }
}
