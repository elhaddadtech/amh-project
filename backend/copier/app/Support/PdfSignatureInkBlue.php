<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Rendu DomPDF : applique une teinte stylo bleu aux signatures raster (filtres CSS non pris en charge).
 */
final class PdfSignatureInkBlue
{
    private const PEN_R = 24;

    private const PEN_G = 88;

    private const PEN_B = 185;

    /**
     * @param  non-empty-string  $dataUri
     * @return non-empty-string
     */
    public static function dataUriToInkBlueOrSame(string $dataUri): string
    {
        $dataUri = trim($dataUri);
        if ($dataUri === '') {
            return $dataUri;
        }
        $out = self::convertDataUriToInkBlue($dataUri);

        return $out ?? $dataUri;
    }

    /**
     * @param  non-empty-string  $dataUri
     * @return non-empty-string|null
     */
    public static function convertDataUriToInkBlue(string $dataUri): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagepng')) {
            return null;
        }
        $dataUri = trim($dataUri);
        if ($dataUri === '' || preg_match('#^data:\s*image/svg\+xml#i', $dataUri)) {
            return null;
        }
        $parts = preg_split('#;base64,#i', $dataUri, 2);
        if (! is_array($parts) || count($parts) !== 2 || $parts[1] === '') {
            return null;
        }
        /** @var non-empty-string $raw64 */
        $raw64 = preg_replace('/\s+/', '', $parts[1]) ?? '';
        if ($raw64 === '') {
            return null;
        }
        /** @phpstan-ignore-next-line */
        $bin = base64_decode($raw64, true);
        if ($bin === false || $bin === '') {
            return null;
        }
        $mimePart = strtolower(trim(substr($parts[0], 5)));
        if ($mimePart !== '' && ! str_contains($mimePart, 'jpeg') && ! str_contains($mimePart, 'png')
            && ! str_contains($mimePart, 'gif') && ! str_contains($mimePart, 'webp')) {
            return null;
        }

        $pngBin = self::pngBinaryInkBlueBallpoint($bin);
        if ($pngBin === null || $pngBin === '') {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($pngBin);
    }

    /**
     * @return non-empty-string|null
     */
    public static function pngBinaryInkBlueBallpoint(string $binary): ?string
    {
        if ($binary === '' || ! function_exists('imagecreatefromstring') || ! function_exists('imagepng')) {
            return null;
        }
        /** @phpstan-ignore-next-line */
        $im = @imagecreatefromstring($binary);
        if ($im === false) {
            return null;
        }
        if (! imageistruecolor($im)) {
            if (! function_exists('imagepalettetotruecolor')) {
                imagedestroy($im);

                return null;
            }
            imagepalettetotruecolor($im);
        }
        imagesavealpha($im, true);
        imagealphablending($im, false);

        $w = imagesx($im);
        $h = imagesy($im);
        if ($w < 1 || $h < 1) {
            imagedestroy($im);

            return null;
        }

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($im, $x, $y);
                $a = ($c >> 24) & 0x7F;
                if ($a >= 127) {
                    continue;
                }
                $r = ($c >> 16) & 0xFF;
                $g = ($c >> 8) & 0xFF;
                $b = $c & 0xFF;
                $lum = 0.299 * $r + 0.587 * $g + 0.114 * $b;
                if ($lum > 246) {
                    continue;
                }
                $ink = max(0.0, min(1.0, (255 - $lum) / 230));
                if ($ink < 0.04) {
                    continue;
                }
                $nr = (int) round(255 * (1 - $ink) + self::PEN_R * $ink);
                $ng = (int) round(255 * (1 - $ink) + self::PEN_G * $ink);
                $nb = (int) round(255 * (1 - $ink) + self::PEN_B * $ink);
                $nr = max(0, min(255, $nr));
                $ng = max(0, min(255, $ng));
                $nb = max(0, min(255, $nb));
                $ncol = imagecolorresolvealpha($im, $nr, $ng, $nb, $a);
                imagesetpixel($im, $x, $y, $ncol);
            }
        }

        ob_start();
        imagepng($im);
        $png = ob_get_clean();
        imagedestroy($im);
        if ($png === false || $png === '') {
            return null;
        }

        return $png;
    }
}
