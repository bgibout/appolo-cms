<?php

namespace Appolo\Cms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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

    /** Redirection enregistrée pour l'adresse demandée (page, catégorie ou fiche de la boutique disparue), sinon null. */
    public static function pour(Request $request): ?RedirectResponse
    {
        $redirect = self::where('from_path', self::normalize($request->getPathInfo()))->first();
        if (! $redirect) {
            return null;
        }
        $redirect->hit();
        $query = $request->getQueryString();

        return redirect()->to($redirect->to_path.($query ? '?'.$query : ''), $redirect->status_code);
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

    /**
     * Liste collée dans l'admin, une redirection par ligne : « ancienne nouvelle », suivie de 302 si elle est temporaire.
     * Séparateurs acceptés : espaces, tabulation, point-virgule, virgule ou flèche. Une ancienne adresse déjà connue est mise à jour.
     *
     * @return array{ajoutees: int, modifiees: int, refusees: list<string>}
     */
    public static function importerListe(string $liste, ?string $note = null): array
    {
        $bilan = ['ajoutees' => 0, 'modifiees' => 0, 'refusees' => []];
        foreach (preg_split('/\R/', $liste) as $ligne) {
            $ligne = trim($ligne);
            if ($ligne === '' || str_starts_with($ligne, '#')) {
                continue;
            }
            $champs = preg_split('/\s*(?:->|→|;|,|\t|\s)\s*/u', $ligne, -1, PREG_SPLIT_NO_EMPTY);
            [$de, $vers, $code] = array_pad($champs, 3, null);
            if (preg_match('#^https?://#', (string) $de)) {
                $de = (string) parse_url($de, PHP_URL_PATH) ?: '/';
            }
            if (! $de || ! $vers || ! str_starts_with($de, '/') || ! preg_match('#^(/|https?://)#', $vers) || ! in_array($code ?? '301', ['301', '302'], true)
                || self::normalize($de) === (str_starts_with($vers, '/') ? self::normalize($vers) : $vers) || count($champs) > 3) {
                $bilan['refusees'][] = $ligne;

                continue;
            }
            $redirection = self::firstOrNew(['from_path' => self::normalize($de)]);
            $bilan[$redirection->exists ? 'modifiees' : 'ajoutees']++;
            $redirection->fill(['to_path' => $vers, 'status_code' => (int) ($code ?? 301), 'note' => $note ?? $redirection->note])->save();
        }

        return $bilan;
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
