<?php

namespace Appolo\Cms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Menu d'un emplacement fixe du site. Les éléments (JSON) pointent vers une page par son id : son adresse suit.
 * Un élément : type (page, ancre, externe, bouton), page_id, label, url, description, icone, masque, nouvel_onglet, enfants.
 * Grand menu : `grand` et `tout_libelle` sur l'élément principal, `media` sur chaque sous-élément.
 */
class Menu extends Model
{
    public const LOCATIONS = [
        'principal' => 'Menu principal',
        'entete-action' => 'Bouton d\'action de l\'en-tête',
        'pied-1' => 'Pied de page · colonne 1',
        'pied-2' => 'Pied de page · colonne 2',
        'pied-3' => 'Pied de page · colonne 3',
        'legal' => 'Barre légale',
    ];

    public const TYPES = ['page' => 'Page du site', 'ancre' => 'Ancre', 'externe' => 'Adresse (autre site ou /guides)', 'bouton' => 'Bouton'];

    protected $fillable = ['location', 'name', 'items'];

    protected function casts(): array
    {
        return ['items' => 'array'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('menus'));
    }

    /**
     * Éléments prêts à afficher : masqués et pages hors ligne retirés, adresses résolues.
     *
     * @return list<array{label: string, url: string, description: ?string, icone: ?string, media: ?int, grand: bool, tout_libelle: ?string, bouton: bool, nouvel_onglet: bool, enfants: list<array>}>
     */
    public static function resolved(string $location): array
    {
        $menu = self::where('location', $location)->first();
        if (! $menu) {
            return [];
        }
        $items = $menu->items ?? [];
        $ids = collect($items)->flatMap(fn ($i) => array_merge([$i['page_id'] ?? null], array_column($i['enfants'] ?? [], 'page_id')))->filter()->unique();
        $pages = Page::published()->whereIn('id', $ids)->get()->keyBy('id');

        return self::resolveItems($items, $pages);
    }

    private static function resolveItems(array $items, $pages): array
    {
        $out = [];
        foreach ($items as $item) {
            if (! empty($item['masque'])) {
                continue;
            }
            $type = $item['type'] ?? 'page';
            $page = $type === 'page' || (in_array($type, ['bouton', 'ancre'], true) && ! empty($item['page_id'])) ? $pages->get($item['page_id'] ?? 0) : null;
            if ($type === 'page' && ! $page) {
                continue;
            }
            $url = match ($type) {
                'page' => $page->path,
                // Une ancre vise la page courante, ou une autre page si elle est choisie (Fonctionnalités#creer).
                'ancre' => ($page?->path ?? '').'#'.ltrim((string) ($item['url'] ?? ''), '#'),
                default => $page?->path ?? (string) ($item['url'] ?? '#'),
            };
            $enfants = self::resolveItems($item['enfants'] ?? [], $pages);
            $out[] = [
                'label' => (string) (($item['label'] ?? null) ?: $page?->title),
                'url' => $url,
                'description' => $item['description'] ?? null,
                'icone' => $item['icone'] ?? null,
                'media' => filled($item['media'] ?? null) ? (int) $item['media'] : null,
                'grand' => ! empty($item['grand']) && count($enfants) > 0,
                'tout_libelle' => $item['tout_libelle'] ?? null,
                'bouton' => $type === 'bouton',
                // Un lien externe vers un autre site s'ouvre dans un nouvel onglet ; une adresse du site (/guides) non.
                'nouvel_onglet' => ! empty($item['nouvel_onglet']) || ($type === 'externe' && preg_match('#^https?://#', $url) === 1),
                'enfants' => $enfants,
            ];
        }

        return $out;
    }
}
