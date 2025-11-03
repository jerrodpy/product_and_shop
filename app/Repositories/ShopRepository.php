<?php

namespace App\Repositories;

use App\Models\Shop;

class ShopRepository extends Repository
{
    /**
     * Specify model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return Shop::class;
    }
}
