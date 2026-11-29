<?php

namespace Appolo\Cms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Version enregistrée d'une page (titre, adresse, statut, blocs, SEO). */
class PageRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'data', 'created_at'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function summary(): string
    {
        return count($this->data['blocks'] ?? []).' blocs · '.(Page::STATUSES[$this->data['status'] ?? ''] ?? '');
    }
}
