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
     * Maak een thumbnail voor het bestand op de standaard-disk en geef het pad
     * terug, of null als het niet lukt (de galerij valt dan terug op het origineel).
     */
    public function make(string $originalPath, ?string $localFile = null): ?string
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

            $image = @imagecreatefromstring(file_get_contents($localFile));

            if ($image === false) {
                return null;
            }

            $image = $this->applyExifOrientation($image, $localFile);
            $image = $this->resize($image);

            ob_start();
            imageinterlace($image, true);
            imagejpeg($image, null, self::QUALITY);
            $jpeg = ob_get_clean();
            imagedestroy($image);

            $thumbnailPath = 'page-content/thumbs/'.pathinfo($originalPath, PATHINFO_FILENAME).'.jpg';
            Storage::disk()->put($thumbnailPath, $jpeg);

            return $thumbnailPath;
        } catch (Throwable $exception) {
            Log::warning('Thumbnail maken mislukt', ['path' => $originalPath, 'error' => $exception->getMessage()]);

            return null;
        } finally {
            if ($tempFile && file_exists($tempFile)) {
                unlink($tempFile);
            }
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
