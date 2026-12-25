<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Maakt verkleinde JPEG-versies van geüploade foto's, zodat galerijen niet
 * de originele camerabestanden van meerdere MB's hoeven te laden.
 * Werkt met elke Laravel-disk (lokaal of Object Storage / S3).
 */
class Thumbnailer
{
    public const MAX_SIZE = 1200;

    public const QUALITY = 80;

    /**
     * Maak een thumbnail voor het bestand op de standaard-disk en geef het pad en
     * de maten terug, of null als het niet lukt (de galerij toont dan het origineel).
     *
     * @return array{thumbnail: string, width: int, height: int}|null
     */
    public function make(string $originalPath, ?string $localFile = null): ?array
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $tempFile = null;

        try {
            if ($localFile === null) {
                $tempFile = tempnam(sys_get_temp_dir(), 'thumb');
                file_put_contents($tempFile, Storage::disk()->get($originalPath));
                $localFile = $tempFile;
            }

            $content = file_get_contents($localFile);
            $this->reserveMemory($content);
            $image = @imagecreatefromstring($content);
            unset($content);

            if ($image === false) {
                return null;
            }

            // Eerst verkleinen: het origineel draaien kost twee keer zoveel geheugen.
            $image = $this->resize($image);
            $image = $this->applyExifOrientation($image, $localFile);
            $size = ['width' => imagesx($image), 'height' => imagesy($image)];

            ob_start();
            imageinterlace($image, true);
            imagejpeg($image, null, self::QUALITY);
            $jpeg = ob_get_clean();
            imagedestroy($image);

            $thumbnailPath = 'page-content/thumbs/'.pathinfo($originalPath, PATHINFO_FILENAME).'.jpg';

            if (! Storage::disk()->put($thumbnailPath, $jpeg)) {
                return null;
            }

            return ['thumbnail' => $thumbnailPath, ...$size];
        } catch (Throwable $exception) {
            Log::warning('Thumbnail maken mislukt', ['path' => $originalPath, 'error' => $exception->getMessage()]);

            return null;
        } finally {
            if ($tempFile && file_exists($tempFile)) {
                unlink($tempFile);
            }
        }
    }

    /**
     * Een uitgepakte foto van 24 megapixel past niet in de standaardlimiet van
     * 128 MB. Verhoog de limiet voor dit verzoek tot wat deze foto nodig heeft.
     */
    private function reserveMemory(string $content): void
    {
        $limit = ini_parse_quantity(ini_get('memory_limit'));
        $size = @getimagesizefromstring($content);

        if ($limit < 0 || ! $size) {
            return;
        }

        // GD gebruikt 4 bytes per pixel, plus wat ruimte voor het verkleinen zelf.
        $needed = memory_get_usage() + $size[0] * $size[1] * 5 + 64 * 1024 * 1024;

        if ($needed > $limit) {
            ini_set('memory_limit', (string) $needed);
        }
    }

    private function resize(\GdImage $image): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::MAX_SIZE / max($width, $height));

        // Altijd naar truecolor met witte achtergrond (voor PNG/GIF met transparantie).
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($resized, 0, 0, imagecolorallocate($resized, 255, 255, 255));
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($image);

        return $resized;
    }

    private function applyExifOrientation(\GdImage $image, string $file): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($file);
        $orientation = is_array($exif) ? ($exif['Orientation'] ?? 1) : 1;

        $rotated = match ((int) $orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        if ($rotated instanceof \GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
