<?php

namespace App\Policies;

use App\Models\Shop;
use App\Models\User;

class ShopPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Shop $shop): bool
    {
        return $this->isOwnerOrAdmin($user, $shop);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Shop $shop): bool
    {
        return $this->isOwnerOrAdmin($user, $shop);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Shop $shop): bool
    {
        return $this->isOwnerOrAdmin($user, $shop);
    }

    private function isOwnerOrAdmin(User $user, Shop $shop): bool
    {
        return $user->isAdmin() || $shop->created_by === $user->id;
    }
}
