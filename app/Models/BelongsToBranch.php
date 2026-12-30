<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

trait BelongsToBranch
{
    protected static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $q) {
            if (($id = Branch::currentId()) !== null) {
                $q->where($q->qualifyColumn('branch_id'), $id);
            }
        });
        static::creating(function ($model) {
            $fromHost = $model->host_id ? Host::withoutGlobalScope('branch')->find($model->host_id)?->branch_id : null;
            $model->branch_id ??= $fromHost ?? (Branch::currentId() ?: Branch::defaultId());
        });
    }
}
