<?php

namespace App\Support;

/**
 * Registry of responsive images (AVIF/WebP at several widths + a fallback).
 *
 * Two manifests are merged:
 *  - public/images/site/manifest.json: images shipped with the site (in git)
 *  - storage/app/public/media/manifest.json: images uploaded in the admin,
 *    served through the public/storage symlink (survives redeploys)
 */
class Images
{
    public const SITE_DIR = 'images/site';

    public const UPLOAD_DIR = 'storage/media';

    /** @var array<string, array{widths: list<int>, width: int, height: int, transparent?: bool, dir?: string}>|null */
    private static ?array $manifest = null;

    /** @return array{widths: list<int>, width: int, height: int, transparent?: bool, dir?: string}|null */
    public static function get(?string $name): ?array
    {
        if (! $name) {
            return null;
        }

        return self::all()[$name] ?? null;
    }

    /** @return array<string, array{widths: list<int>, width: int, height: int, transparent?: bool, dir?: string}> */
    public static function all(): array
    {
        return self::$manifest ??= array_merge(
            self::read(public_path(self::SITE_DIR.'/manifest.json')),
            self::read(self::uploadManifestPath()),
        );
    }

    /** Names usable in image pickers, sorted. @return list<string> */
    public static function names(bool $includeTransparent = true): array
    {
        return collect(self::all())
            ->filter(fn (array $info) => $includeTransparent || empty($info['transparent']))
            ->keys()->sort()->values()->all();
    }

    /** Path (relative to public/) of one file of an image, e.g. path('pipeline', '-480.webp'). */
    public static function path(string $name, string $suffix): string
    {
        $dir = self::get($name)['dir'] ?? self::SITE_DIR;

        return "{$dir}/{$name}{$suffix}";
    }

    public static function url(string $name, string $suffix): string
    {
        return asset(self::path($name, $suffix));
    }

    /** Relative path of the fallback (largest, non-responsive) file. */
    public static function fallbackPath(string $name): string
    {
        return self::path($name, ! empty(self::get($name)['transparent']) ? '.png' : '.jpg');
    }

    public static function fallback(string $name): string
    {
        return asset(self::fallbackPath($name));
    }

    public static function srcset(string $name, string $format): string
    {
        $info = self::get($name);

        return collect($info['widths'] ?? [])
            ->map(fn (int $w) => self::url($name, "-{$w}.{$format}")." {$w}w")
            ->implode(', ');
    }

    /**
     * Register an uploaded image so it can be rendered with <x-img>.
     *
     * @param  array{widths: list<int>, width: int, height: int, transparent?: bool}  $info
     */
    public static function put(string $name, array $info): void
    {
        $manifest = self::read(self::uploadManifestPath());
        $manifest[$name] = $info + ['dir' => self::UPLOAD_DIR];
        self::write($manifest);
    }

    public static function forget(string $name): void
    {
        $manifest = self::read(self::uploadManifestPath());
        unset($manifest[$name]);
        self::write($manifest);
    }

    public static function isUpload(string $name): bool
    {
        return (self::get($name)['dir'] ?? null) === self::UPLOAD_DIR;
    }

    public static function uploadManifestPath(): string
    {
        return storage_path('app/public/media/manifest.json');
    }

    /** @return array<string, mixed> */
    private static function read(string $path): array
    {
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    /** @param  array<string, mixed>  $manifest */
    private static function write(array $manifest): void
    {
        $path = self::uploadManifestPath();
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
        self::$manifest = null;
    }
}
