<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EvidenceImageService
{
    /**
     * Optimiza y almacena una imagen de evidencia en el disco público:
     * - Corrige orientación EXIF en JPEG si está disponible.
     * - Redimensiona proporcionalmente a un máximo de $maxDimension px.
     * - Recomprime a WebP (o JPEG si WebP no está soportado) eliminando metadatos EXIF.
     * - Si GD no puede procesarla, almacena el archivo original sin fallar.
     */
    public function storeOptimized(
        UploadedFile $file,
        string $directory = 'evidences',
        int $maxDimension = 1600,
        int $quality = 80
    ): string {
        if (! function_exists('imagecreatefromstring')) {
            return $file->store($directory, 'public');
        }

        $rawBytes = @file_get_contents($file->getRealPath());
        if ($rawBytes === false || $rawBytes === '') {
            return $file->store($directory, 'public');
        }

        $source = @imagecreatefromstring($rawBytes);
        if ($source === false) {
            return $file->store($directory, 'public');
        }

        $source = $this->fixOrientationIfNeeded($source, $file);

        $origWidth = imagesx($source);
        $origHeight = imagesy($source);

        if ($origWidth <= 0 || $origHeight <= 0) {
            imagedestroy($source);

            return $file->store($directory, 'public');
        }

        $targetWidth = $origWidth;
        $targetHeight = $origHeight;

        if ($origWidth > $maxDimension || $origHeight > $maxDimension) {
            if ($origWidth >= $origHeight) {
                $targetWidth = $maxDimension;
                $targetHeight = max(1, (int) round($origHeight * ($maxDimension / $origWidth)));
            } else {
                $targetHeight = $maxDimension;
                $targetWidth = max(1, (int) round($origWidth * ($maxDimension / $origHeight)));
            }
        }

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        if ($canvas === false) {
            imagedestroy($source);

            return $file->store($directory, 'public');
        }

        // Preservar fondo blanco limpio en caso de transparencia PNG/WebP al convertir a JPEG/WebP
        imagealphablending($canvas, true);
        imagesavealpha($canvas, false);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $white);

        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $origWidth,
            $origHeight
        );

        imagedestroy($source);

        $useWebp = function_exists('imagewebp');
        $extension = $useWebp ? 'webp' : 'jpg';
        $relativePath = trim($directory, '/').'/'.Str::uuid()->toString().'.'.$extension;

        ob_start();
        $encoded = $useWebp
            ? @imagewebp($canvas, null, $quality)
            : @imagejpeg($canvas, null, $quality);
        $outputBytes = ob_get_clean();

        imagedestroy($canvas);

        if (! $encoded || ! is_string($outputBytes) || $outputBytes === '') {
            return $file->store($directory, 'public');
        }

        Storage::disk('public')->put($relativePath, $outputBytes);

        return $relativePath;
    }

    /**
     * Corrige la rotación EXIF en fotografías JPEG capturadas en orientación vertical desde móviles.
     *
     * @param  \GdImage  $image
     * @return \GdImage
     */
    protected function fixOrientationIfNeeded($image, UploadedFile $file)
    {
        if (! function_exists('exif_read_data') || ! function_exists('imagerotate')) {
            return $image;
        }

        $mime = strtolower((string) $file->getMimeType());
        if (! str_contains($mime, 'jpeg') && ! str_contains($mime, 'jpg')) {
            return $image;
        }

        $exif = @exif_read_data($file->getRealPath());
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle !== 0) {
            $rotated = @imagerotate($image, $angle, 0);
            if ($rotated !== false) {
                imagedestroy($image);

                return $rotated;
            }
        }

        return $image;
    }
}
