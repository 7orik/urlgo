<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RedirectRule extends Model
{
    public function target()
    {
        return $this->belongsTo(RedirectTarget::class, 'target_id');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('enabled', true)->where('weight', '>', 0)
            ->whereHas('target', fn (Builder $target) => $target->where('enabled', true));
    }
}
