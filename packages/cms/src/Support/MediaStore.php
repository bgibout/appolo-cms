<?php

namespace Appolo\Cms\Support;

use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Enregistrement des fichiers de la médiathèque : contrôle, conversion WebP, variantes, nettoyage des SVG. */
class MediaStore
{
    public const ACCEPTED = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml', 'video/mp4'];

    /** Crée un média à partir d'un fichier local (envoi depuis l'admin ou import). */
    public static function create(string $file, string $originalName, array $attributes = []): Media
    {
        $media = new Media(['uuid' => (string) Str::uuid()] + $attributes);
        self::write($media, $file, $originalName);
        $media->name ??= Str::of(pathinfo($originalName, PATHINFO_FILENAME))->replace(['-', '_'], ' ')->squish()->ucfirst()->toString();
        $media->save();

        return $media;
    }

    /** Remplace le fichier d'un média sans changer son adresse. Le nouveau fichier doit être du même type. */
    public static function replace(Media $media, string $file, string $originalName): Media
    {
        $type = self::typeOf(self::mime($file));
        if ($type !== $media->type) {
            throw new InvalidArgumentException('Le nouveau fichier doit être du même type ('.Media::TYPES[$media->type].').');
        }
        Storage::disk('public')->deleteDirectory('media/'.$media->uuid);
        self::write($media, $file, $originalName);
        $media->touch();
        $media->save();

        return $media;
    }

    public static function maxBytes(): int
    {
        return (int) Setting::get('media_max_mo', 20) * 1024 * 1024;
    }

    private static function write(Media $media, string $file, string $originalName): void
    {
        $mime = self::mime($file);
        if (! in_array($mime, self::ACCEPTED, true)) {
            throw new InvalidArgumentException("Format refusé ($mime) : JPEG, PNG, WebP, GIF, SVG ou MP4.");
        }
        if (filesize($file) > self::maxBytes()) {
            throw new InvalidArgumentException('Fichier trop lourd : '.Setting::get('media_max_mo', 20).' Mo au plus.');
        }

        $media->type = self::typeOf($mime);
        $media->original_name = $originalName;
        $dir = 'media/'.$media->uuid;
        $disk = Storage::disk('public');

        if ($media->type === 'video') {
            $disk->putFileAs($dir, $file, 'video.mp4');
            $media->fill(['mime' => 'video/mp4', 'size' => filesize($file), 'width' => null, 'height' => null, 'variants' => null]);

            return;
        }

        if ($media->type === 'svg') {
            $svg = SvgSanitizer::clean((string) file_get_contents($file));
            $disk->put("$dir/image.svg", $svg);
            [$w, $h] = SvgSanitizer::size($svg);
            $media->fill(['mime' => 'image/svg+xml', 'size' => strlen($svg), 'width' => $w, 'height' => $h, 'variants' => null]);

            return;
        }

        $image = self::load($file, $mime);
        $width = imagesx($image);
        $height = imagesy($image);
        if ($width > Media::MAX_WIDTH) {
            $image = self::scale($image, Media::MAX_WIDTH);
            $height = imagesy($image);
            $width = Media::MAX_WIDTH;
        }
        $disk->put("$dir/image.webp", self::webp($image));
        $variants = [];
        foreach (Media::WIDTHS as $w) {
            if ($w < $width) {
                $disk->put("$dir/image-$w.webp", self::webp(self::scale($image, $w)));
                $variants[] = $w;
            }
        }
        $media->fill(['mime' => 'image/webp', 'size' => $disk->size("$dir/image.webp"), 'width' => $width, 'height' => $height, 'variants' => $variants]);
    }

    public static function mime(string $file): string
    {
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file);
        if (in_array($mime, ['text/xml', 'application/xml', 'text/plain', 'image/svg'], true) && str_contains((string) file_get_contents($file, false, null, 0, 2048), '<svg')) {
            return 'image/svg+xml';
        }

        return $mime;
    }

    private static function typeOf(string $mime): string
    {
        return match (true) {
            $mime === 'image/svg+xml' => 'svg',
            str_starts_with($mime, 'video/') => 'video',
            default => 'image',
        };
    }

    private static function load(string $file, string $mime): \GdImage
    {
        $image = @imagecreatefromstring((string) file_get_contents($file));
        if (! $image) {
            throw new InvalidArgumentException('Image illisible.');
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($file)['Orientation'] ?? 1;
            $image = match ((int) $orientation) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => $image,
            };
        }
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    private static function scale(\GdImage $image, int $width): \GdImage
    {
        $scaled = imagescale($image, $width, -1, IMG_BICUBIC);
        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);

        return $scaled;
    }

    private static function webp(\GdImage $image): string
    {
        ob_start();
        imagewebp($image, null, 82);

        return (string) ob_get_clean();
    }
}
