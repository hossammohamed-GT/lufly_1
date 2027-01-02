<?php declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use Throwable;

/**
 * Reduce popup images without upscaling them or sacrificing quality unnecessarily.
 * The original file is returned untouched when it already fits the upload limit.
 */
final class ImageOptimizer
{
    private const QUALITY_STEPS = [95, 92, 88, 84, 80, 76, 72, 68, 64, 60];

    public function optimize(array $file): array
    {
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp) || !is_readable($tmp)) {
            throw new InvalidArgumentException('The uploaded image could not be read.');
        }

        $info = @getimagesize($tmp);
        if ($info === false || empty($info[0]) || empty($info[1])) {
            throw new InvalidArgumentException('The selected file is not a valid image.');
        }

        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $mime = (string) ($info['mime'] ?? '');
        $allowed = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        ];
        if (!isset($allowed[$extension]) || $mime !== $allowed[$extension]) {
            throw new InvalidArgumentException('Use a JPG, JPEG, PNG, or WebP image.');
        }

        $width = (int) $info[0];
        $height = (int) $info[1];
        $maxBytes = $this->maxBytes();
        $maxWidth = $this->positiveConfig('home-promotions.popup.image.max_width', 3840);
        $maxHeight = $this->positiveConfig('home-promotions.popup.image.max_height', 2160);
        $size = $this->fileSize($tmp, $file);

        // Avoid recompression when no size reduction is needed: this preserves
        // the original pixels and metadata for already suitable uploads.
        if ($size <= $maxBytes) {
            // UploadService trusts the uploaded size metadata. Keep it aligned
            // with the actual file when no recompression is necessary.
            $file['size'] = $size;
            return $file;
        }

        if ($this->gdSupports($extension)) {
            return $this->optimizeGd($file, $info, $maxBytes, $maxWidth, $maxHeight);
        }
        if (class_exists(\Imagick::class)) {
            return $this->optimizeImagick($file, $info, $maxBytes, $maxWidth, $maxHeight);
        }

        throw new InvalidArgumentException('This image is too large to optimize because PHP GD or Imagick is not available.');
    }

    private function optimizeGd(array $file, array $info, int $maxBytes, int $maxWidth, int $maxHeight): array
    {
        $tmp = (string) $file['tmp_name'];
        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $outputMime = (string) $info['mime'];
        $source = $this->loadGd($tmp, $extension);
        if ($source === false) {
            throw new InvalidArgumentException('The selected image could not be decoded.');
        }

        $temp = tempnam(sys_get_temp_dir(), 'lufly-popup-');
        if ($temp === false) {
            imagedestroy($source);
            throw new InvalidArgumentException('A temporary image could not be created.');
        }

        $width = (int) $info[0];
        $height = (int) $info[1];
        $scale = min(1, $maxWidth / $width, $maxHeight / $height);
        $currentWidth = max(1, (int) floor($width * $scale));
        $currentHeight = max(1, (int) floor($height * $scale));
        $lastSize = $this->fileSize($tmp, $file);
        $webPFallback = $extension === 'png' && $this->gdSupports('webp');
        $usedWebPFallback = false;

        try {
            for ($attempt = 0; $attempt < 12; $attempt++) {
                $canvas = $this->makeCanvas($source, $currentWidth, $currentHeight, $extension);
                try {
                    foreach ($this->qualitySteps($extension) as $quality) {
                        if (!$this->writeGd($canvas, $temp, $extension, $quality)) {
                            continue;
                        }
                        clearstatcache(true, $temp);
                        $outputSize = @filesize($temp);
                        if (is_int($outputSize) && $outputSize > 0 && $outputSize <= $maxBytes) {
                            return $this->optimizedFile($file, $temp, $extension, $outputMime, $outputSize);
                        }
                        if (is_int($outputSize) && $outputSize > 0) {
                            $lastSize = $outputSize;
                        }
                    }
                } finally {
                    if ($canvas !== $source) {
                        imagedestroy($canvas);
                    }
                }

                // PNG is lossless, but a large noisy PNG can require a big
                // reduction. Try high-quality WebP first to retain more detail
                // and, when present, the original alpha channel.
                if ($webPFallback && !$usedWebPFallback) {
                    $usedWebPFallback = true;
                    $extension = 'webp';
                    $outputMime = 'image/webp';
                    continue;
                }

                [$currentWidth, $currentHeight] = $this->nextDimensions(
                    $currentWidth,
                    $currentHeight,
                    $lastSize,
                    $maxBytes,
                );
            }

            throw new InvalidArgumentException('The image could not be reduced to the allowed upload size.');
        } catch (Throwable $exception) {
            @unlink($temp);
            throw $exception;
        } finally {
            imagedestroy($source);
        }
    }

    private function optimizeImagick(array $file, array $info, int $maxBytes, int $maxWidth, int $maxHeight): array
    {
        $tmp = (string) $file['tmp_name'];
        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $temp = tempnam(sys_get_temp_dir(), 'lufly-popup-');
        if ($temp === false) {
            throw new InvalidArgumentException('A temporary image could not be created.');
        }

        $source = null;
        try {
            $source = new \Imagick($tmp);
            $source->setIteratorIndex(0);
            if (method_exists($source, 'autoOrientImage')) {
                $source->autoOrientImage();
            }
            $sourceWidth = $source->getImageWidth();
            $sourceHeight = $source->getImageHeight();
            $scale = min(1, $maxWidth / $sourceWidth, $maxHeight / $sourceHeight);
            $currentWidth = max(1, (int) floor($sourceWidth * $scale));
            $currentHeight = max(1, (int) floor($sourceHeight * $scale));
            $lastSize = $this->fileSize($tmp, $file);
            $format = $extension === 'png' ? 'png' : ($extension === 'webp' ? 'webp' : 'jpeg');

            for ($attempt = 0; $attempt < 12; $attempt++) {
                foreach ($this->qualitySteps($extension) as $quality) {
                    // Imagick may retain the first encoding settings on the
                    // same object, so use a fresh clone for every quality.
                    $working = clone $source;
                    try {
                        if ($currentWidth !== $sourceWidth || $currentHeight !== $sourceHeight) {
                            $working->resizeImage($currentWidth, $currentHeight, \Imagick::FILTER_LANCZOS, 1);
                        }
                        $working->setImageFormat($format);
                        $working->setImageCompressionQuality($quality);
                        if (!$working->writeImage($temp)) {
                            continue;
                        }
                        clearstatcache(true, $temp);
                        $outputSize = @filesize($temp);
                        if (is_int($outputSize) && $outputSize > 0 && $outputSize <= $maxBytes) {
                            return $this->optimizedFile($file, $temp, $extension, (string) $info['mime'], $outputSize);
                        }
                        if (is_int($outputSize) && $outputSize > 0) {
                            $lastSize = $outputSize;
                        }
                    } finally {
                        $working->clear();
                        $working->destroy();
                    }
                }

                [$currentWidth, $currentHeight] = $this->nextDimensions(
                    $currentWidth,
                    $currentHeight,
                    $lastSize,
                    $maxBytes,
                );
            }

            throw new InvalidArgumentException('The image could not be reduced to the allowed upload size.');
        } catch (Throwable $exception) {
            @unlink($temp);
            throw $exception;
        } finally {
            if ($source instanceof \Imagick) {
                $source->clear();
                $source->destroy();
            }
        }
    }

    private function loadGd(string $tmp, string $extension)
    {
        return match ($extension) {
            'jpg', 'jpeg' => @imagecreatefromjpeg($tmp),
            'png' => @imagecreatefrompng($tmp),
            'webp' => @imagecreatefromwebp($tmp),
            default => false,
        };
    }

    private function gdSupports(string $extension): bool
    {
        if (!function_exists('imagecreatetruecolor')) {
            return false;
        }
        return match ($extension) {
            'jpg', 'jpeg' => function_exists('imagecreatefromjpeg') && function_exists('imagejpeg'),
            'png' => function_exists('imagecreatefrompng') && function_exists('imagepng'),
            'webp' => function_exists('imagecreatefromwebp') && function_exists('imagewebp'),
            default => false,
        };
    }

    private function makeCanvas($source, int $width, int $height, string $extension)
    {
        if ($width === imagesx($source) && $height === imagesy($source)) {
            return $source;
        }

        $canvas = imagecreatetruecolor($width, $height);
        if ($canvas === false) {
            throw new InvalidArgumentException('The image could not be resized.');
        }
        if (in_array($extension, ['png', 'webp'], true)) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefill($canvas, 0, 0, $transparent);
        }
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
        return $canvas;
    }

    private function writeGd($image, string $path, string $extension, int $quality): bool
    {
        return match ($extension) {
            'jpg', 'jpeg' => @imagejpeg($image, $path, $quality),
            'png' => @imagepng($image, $path, 9),
            'webp' => @imagewebp($image, $path, $quality),
            default => false,
        };
    }

    private function qualitySteps(string $extension): array
    {
        // PNG compression is lossless; reduce its dimensions instead of its pixels.
        return $extension === 'png' ? [9] : self::QUALITY_STEPS;
    }

    private function nextDimensions(int $width, int $height, int $lastSize, int $maxBytes): array
    {
        $ratio = $maxBytes / max(1, $lastSize);
        $factor = $ratio >= 1 ? .85 : max(.5, min(.85, sqrt($ratio) * .95));
        $newWidth = max(1, (int) floor($width * $factor));
        $newHeight = max(1, (int) floor($height * $factor));
        if ($newWidth === $width && $newHeight === $height) {
            if ($width >= $height && $width > 1) {
                $newWidth = $width - 1;
            } elseif ($height > 1) {
                $newHeight = $height - 1;
            }
        }
        return [$newWidth, $newHeight];
    }

    private function optimizedFile(array $file, string $temp, string $extension, string $mime, int $size): array
    {
        $originalName = (string) ($file['name'] ?? 'popup-image');
        $baseName = pathinfo($originalName, PATHINFO_FILENAME);
        if ($baseName === '') {
            $baseName = 'popup-image';
        }
        return array_merge($file, [
            'name' => $baseName . '.' . $extension,
            'tmp_name' => $temp,
            'type' => $mime,
            'size' => $size,
            'error' => UPLOAD_ERR_OK,
        ]);
    }

    private function maxBytes(): int
    {
        return $this->positiveConfig('uploads.max_size_kb', 10240) * 1024;
    }

    private function positiveConfig(string $key, int $default): int
    {
        return max(1, (int) config($key, $default));
    }

    private function fileSize(string $tmp, array $file): int
    {
        $size = @filesize($tmp);
        return is_int($size) && $size > 0 ? $size : max(0, (int) ($file['size'] ?? 0));
    }
}
