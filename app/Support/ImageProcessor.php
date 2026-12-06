<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns an uploaded image into the responsive set used by <x-img>:
 *  - photos: {name}-{w}.avif / .webp at several widths + {name}.jpg fallback
 *  - cut-outs (transparent): {name}.webp + {name}.png
 * Files are written to storage/app/public/media and registered in the
 * upload manifest (see Images).
 */
class ImageProcessor
{
    /** Target widths; only those smaller than the original are produced, plus the original (capped). */
    public const WIDTHS = [480, 960, 1600];

    public const MAX_WIDTH = 2400;

    /** @return array{name: string, widths: list<int>, width: int, height: int, transparent: bool} */
    public function process(UploadedFile $file, string $label, bool $transparent = false): array
    {
        $source = $this->load($file);
        $source = $this->orient($source, $file);

        $origW = imagesx($source);
        $origH = imagesy($source);
        $base = Str::slug(Str::limit($label, 40, '')) ?: 'image';
        $name = 'u-'.$base.'-'.Str::lower(Str::random(6));
        $dir = storage_path('app/public/media');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if ($transparent) {
            $img = $this->resize($source, min($origW, 1600), true);
            imagewebp($img, "{$dir}/{$name}.webp", 85);
            imagepng($img, "{$dir}/{$name}.png", 8);
            $info = ['widths' => [imagesx($img)], 'width' => imagesx($img), 'height' => imagesy($img), 'transparent' => true];
        } else {
            $maxW = min($origW, self::MAX_WIDTH);
            $widths = array_values(array_filter(self::WIDTHS, fn ($w) => $w < $maxW));
            $widths[] = $maxW;
            foreach ($widths as $w) {
                $img = $this->resize($source, $w, false);
                imageavif($img, "{$dir}/{$name}-{$w}.avif", 55, 6);
                imagewebp($img, "{$dir}/{$name}-{$w}.webp", 80);
            }
            $fallback = $this->resize($source, min($maxW, 1600), false);
            imagejpeg($fallback, "{$dir}/{$name}.jpg", 82);
            $info = ['widths' => $widths, 'width' => $maxW, 'height' => (int) round($origH * $maxW / $origW)];
        }

        Images::put($name, $info);

        return ['name' => $name, 'transparent' => $transparent] + $info;
    }

    /** Remove every generated file of an uploaded image. */
    public function delete(string $name): void
    {
        if (! Images::isUpload($name) || ! preg_match('/^u-[a-z0-9-]+$/', $name)) {
            return;
        }

        $dir = storage_path('app/public/media');
        foreach (scandir($dir) ?: [] as $file) {
            if (preg_match('/^'.preg_quote($name, '/').'(-\d+)?\.(avif|webp|jpg|png)$/', $file)) {
                @unlink("{$dir}/{$file}");
            }
        }
        Images::forget($name);
    }

    private function load(UploadedFile $file): GdImage
    {
        $data = file_get_contents($file->getRealPath());
        $img = $data !== false ? @imagecreatefromstring($data) : false;
        if (! $img instanceof GdImage) {
            throw new RuntimeException('The file could not be read as an image.');
        }

        return $img;
    }

    /** Apply EXIF orientation from phone cameras. */
    private function orient(GdImage $img, UploadedFile $file): GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $img;
        }

        $exif = @exif_read_data($file->getRealPath());

        return match ((int) ($exif['Orientation'] ?? 1)) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => $img,
        };
    }

    private function resize(GdImage $src, int $width, bool $alpha): GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $height = max(1, (int) round($h * $width / $w));
        $dst = imagecreatetruecolor($width, $height);

        if ($alpha) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        } else {
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $width, $height, $w, $h);

        return $dst;
    }
}
