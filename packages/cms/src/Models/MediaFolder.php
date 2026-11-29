<?php

namespace Appolo\Cms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MediaFolder extends Model
{
    protected $fillable = ['name'];

    public function media(): HasMany
    {
        return $this->hasMany(Media::class, 'folder_id');
    }
}
