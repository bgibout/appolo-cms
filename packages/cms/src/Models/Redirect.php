<?php

namespace Appolo\Cms\Models;

use Illuminate\Database\Eloquent\Model;

/** Redirection d'une ancienne adresse du site (301 par défaut). Créée à la main ou au changement d'adresse d'une page. */
class Redirect extends Model
{
    protected $fillable = ['from_path', 'to_path', 'status_code', 'note'];

    protected function casts(): array
    {
        return ['last_hit_at' => 'datetime'];
    }

    public static function normalize(string $path): string
    {
        $path = '/'.trim(parse_url($path, PHP_URL_PATH) ?? '', '/');

        return $path === '/' ? '/' : $path;
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $redirect): void {
            $redirect->from_path = self::normalize($redirect->from_path);
            if (str_starts_with($redirect->to_path, '/')) {
                $redirect->to_path = self::normalize($redirect->to_path);
            }
        });
    }

    /** Ancienne adresse → nouvelle, sans chaîne : les redirections qui menaient à l'ancienne mènent désormais à la nouvelle. */
    public static function record(string $from, string $to): void
    {
        $from = self::normalize($from);
        $to = self::normalize($to);
        if ($from === $to) {
            return;
        }
        self::where('to_path', $from)->update(['to_path' => $to]);
        self::updateOrCreate(['from_path' => $from], ['to_path' => $to, 'status_code' => 301, 'note' => 'Changement d\'adresse de la page']);
        self::where('from_path', $to)->delete();
    }

    public static function forget(string $path): void
    {
        self::where('from_path', self::normalize($path))->delete();
    }

    public function hit(): void
    {
        $this->increment('hits', 1, ['last_hit_at' => now()]);
    }
}
