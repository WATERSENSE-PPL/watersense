<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    protected $fillable = ['name'];

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class);
    }

    /** Pengawas kawasan yang memegang kawasan ini. */
    public function supervisors(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
