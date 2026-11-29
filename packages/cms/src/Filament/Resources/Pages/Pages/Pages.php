<?php

namespace Appolo\Cms\Filament\Resources\Pages\Pages;

/** Règles communes à la création et à la modification d'une page. */
class Pages
{
    public static function prepare(array $data): array
    {
        if (($data['status'] ?? null) !== 'programmee') {
            $data['published_at'] = ($data['status'] ?? null) === 'publiee' ? ($data['published_at'] ?? now()) : null;
        }

        return $data;
    }
}
