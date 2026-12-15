<?php

namespace Appolo\Cms\Support;

use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Setting;

/**
 * Où un média est utilisé. Convention : dans les blocs, le SEO et les réglages, un champ qui référence un média
 * s'appelle « media », « medias » ou se termine par « _media » / « _medias ».
 */
class MediaUsage
{
    /** @return list<string> */
    public static function of(Media $media): array
    {
        $found = [];
        foreach (Page::query()->get(['id', 'title', 'blocks', 'seo']) as $page) {
            if (in_array($media->id, self::ids(['blocks' => $page->blocks, 'seo' => $page->seo]), true)) {
                $found[] = 'Page « '.$page->title.' »';
            }
        }
        foreach (Guide::query()->get(['id', 'title', 'cover_media', 'blocks', 'seo']) as $guide) {
            if (in_array($media->id, self::ids(['cover_media' => $guide->cover_media, 'blocks' => $guide->blocks, 'seo' => $guide->seo]), true)) {
                $found[] = 'Guide « '.$guide->title.' »';
            }
        }
        foreach (Realisation::query()->get(['id', 'title', 'cover_media', 'blocks', 'seo']) as $realisation) {
            if (in_array($media->id, self::ids(['cover_media' => $realisation->cover_media, 'blocks' => $realisation->blocks, 'seo' => $realisation->seo]), true)) {
                $found[] = 'Réalisation « '.$realisation->title.' »';
            }
        }
        foreach (Menu::query()->get() as $menu) {
            if (in_array($media->id, self::ids($menu->items ?? []), true)) {
                $found[] = 'Menu « '.$menu->name.' »';
            }
        }
        if (in_array($media->id, self::ids(Setting::values()), true)) {
            $found[] = 'Réglages du site';
        }

        return $found;
    }

    /** @return list<int> identifiants de tous les médias employés (pages, guides, réalisations, menus, réglages) */
    public static function idsEmployes(): array
    {
        $ids = [];
        foreach (Page::query()->get(['blocks', 'seo']) as $page) {
            array_push($ids, ...self::ids(['blocks' => $page->blocks, 'seo' => $page->seo]));
        }
        foreach ([Guide::class, Realisation::class] as $modele) {
            foreach ($modele::query()->get(['cover_media', 'blocks', 'seo']) as $c) {
                array_push($ids, ...self::ids(['cover_media' => $c->cover_media, 'blocks' => $c->blocks, 'seo' => $c->seo]));
            }
        }
        foreach (Menu::query()->get() as $menu) {
            array_push($ids, ...self::ids($menu->items ?? []));
        }
        array_push($ids, ...self::ids(Setting::values()));

        return array_values(array_unique($ids));
    }

    /** @return list<int> identifiants de médias trouvés dans une structure de blocs */
    public static function ids(mixed $data): array
    {
        $ids = [];
        $walk = function (mixed $node) use (&$walk, &$ids): void {
            if (! is_array($node)) {
                return;
            }
            foreach ($node as $key => $value) {
                if (is_string($key) && preg_match('/(^|_)medias?$/', $key)) {
                    foreach ((array) $value as $id) {
                        if (is_numeric($id)) {
                            $ids[] = (int) $id;
                        }
                    }
                } else {
                    $walk($value);
                }
            }
        };
        $walk($data);

        return array_values(array_unique($ids));
    }
}
