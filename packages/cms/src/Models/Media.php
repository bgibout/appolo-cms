<?php

namespace Appolo\Cms\Models;

use Appolo\Cms\Support\MediaUsage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Fichier de la médiathèque (disque public, dossier media/{uuid}). Les images sont converties en WebP :
 * image.webp (2400 px au plus) et une variante par largeur utile (image-480.webp…). Les SVG sont nettoyés,
 * les vidéos restent en MP4. Remplacer le fichier garde le même uuid, donc la même adresse.
 */
class Media extends Model
{
    public const TYPES = ['image' => 'Image', 'svg' => 'SVG', 'video' => 'Vidéo'];

    public const WIDTHS = [480, 960, 1600];

    public const MAX_WIDTH = 2400;

    protected $fillable = ['folder_id', 'uuid', 'type', 'name', 'original_name', 'mime', 'size', 'width', 'height', 'variants', 'alt', 'credit', 'caption', 'focal_x', 'focal_y'];

    protected function casts(): array
    {
        return ['variants' => 'array'];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Media $media) => Storage::disk('public')->deleteDirectory('media/'.$media->uuid));
        static::saved(fn () => self::flushCache());
    }

    /** @var array<int, ?Media> */
    private static array $cache = [];

    /** Média par identifiant, gardé en mémoire le temps de la requête (une page en affiche beaucoup). */
    public static function cached(mixed $id): ?Media
    {
        if (! is_numeric($id)) {
            return null;
        }

        return self::$cache[(int) $id] ??= self::find((int) $id);
    }

    public static function flushCache(): void
    {
        self::$cache = [];
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'folder_id');
    }

    public function fileName(): string
    {
        return match ($this->type) {
            'svg' => 'image.svg',
            'video' => 'video.mp4',
            default => 'image.webp',
        };
    }

    public function path(?int $width = null): string
    {
        $file = $width && $this->type === 'image' ? "image-$width.webp" : $this->fileName();

        return "media/{$this->uuid}/$file";
    }

    public function url(?int $width = null): string
    {
        // Une variante plus large que l'original n'existe pas : on sert alors l'original.
        if ($width !== null && ! in_array($width, $this->variants ?? [], true)) {
            $width = null;
        }

        return Storage::disk('public')->url($this->path($width)).'?v='.$this->updated_at?->timestamp;
    }

    public function srcset(): ?string
    {
        if ($this->type !== 'image') {
            return null;
        }
        $parts = array_map(fn (int $w) => $this->url($w)." {$w}w", $this->variants ?? []);
        $parts[] = $this->url().' '.$this->width.'w';

        return implode(', ', $parts);
    }

    public function focalPosition(): string
    {
        return "{$this->focal_x}% {$this->focal_y}%";
    }

    public function isImage(): bool
    {
        return in_array($this->type, ['image', 'svg'], true);
    }

    /** @return list<string> pages, menus et réglages qui l'utilisent */
    public function usages(): array
    {
        return MediaUsage::of($this);
    }

    public function isUsed(): bool
    {
        return $this->usages() !== [];
    }

    public function humanSize(): string
    {
        return $this->size >= 1048576 ? number_format($this->size / 1048576, 1, ',', ' ').' Mo' : max(1, (int) round($this->size / 1024)).' Ko';
    }

    /** Image aux proportions d'un écran en hauteur (téléphone, tablette : 10/16 ou plus étroit), à montrer entière dans un cadre. */
    public function estEcranEnHauteur(): bool
    {
        return $this->width > 0 && $this->height >= 1.5 * $this->width;
    }
}
