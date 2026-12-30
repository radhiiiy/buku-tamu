<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $guarded = [];

    /** null = semua cabang (super admin / konsol); 0 = tidak boleh melihat apa pun. */
    public static function currentId(): ?int
    {
        if ($id = request()->attributes->get('branch.id')) {
            return $id;
        }
        if (! $user = auth()->user()) {
            return null;
        }
        if ($user->isSuperAdmin()) {
            return session('branch_id') ? (int) session('branch_id') : null;
        }

        return (int) $user->branch_id;
    }

    public static function defaultId(): ?int
    {
        return static::query()->orderBy('id')->value('id');
    }
}
