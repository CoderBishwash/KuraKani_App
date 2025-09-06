<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class BlockedUsersScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $userId = Auth::id();

        if (!$userId) {
            return;
        }

        $builder->whereNotIn('id', function ($query) use ($userId) {
            $query->select('blocked_id')
                  ->from('blocks')
                  ->where('blocker_id', $userId);
        })->whereNotIn('id', function ($query) use ($userId) {
            $query->select('blocker_id')
                  ->from('blocks')
                  ->where('blocked_id', $userId);
        });
    }
}
