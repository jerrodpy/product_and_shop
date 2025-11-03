<?php

namespace App\Traits;

use App\Models\User;

trait HasCreatedBy
{
    public static function bootHasCreatedBy(): void
    {
        static::creating(function ($model) {
            $auth = \auth('sanctum');

            if ($auth->check()) {
                /** @var User $user */
                $user = $auth->user();
                $model->created_by = $user->id;
            }
        });
    }
}
