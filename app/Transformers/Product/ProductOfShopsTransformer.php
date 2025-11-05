<?php

namespace App\Transformers\Product;

use App\Models\Company;
use App\Models\Shop;
use App\Models\User;
use App\Transformers\Transformer;
use League\Fractal\Resource\Item;

class ProductOfShopsTransformer extends Transformer
{
    /**
     * @var array<int,string>
     */
    protected array $defaultIncludes = [
        'company',
        'createdBy',
    ];

    /**
     * Transform entity.
     *
     * @param Shop $shop
     *
     * @return array<mixed,mixed>
     */
    public function transform($shop): array
    {
        return $shop->only([
            'id',
            'name',
            'email',
            'active_flag',
            'opening_hours',
            'email',
        ]);
    }

    /**
     * @param Shop $shop
     *
     * @return Item
     */
    public function includeCreatedBy(Shop $shop): Item
    {
        return $this->item($shop->createdBy, fn (User $user) => $user->only([
            'id',
            'first_name',
            'last_name',
            'email',
        ]));
    }

    /**
     * @param Shop $shop
     *
     * @return Item
     */
    public function includeCompany(Shop $shop): Item
    {
        return $this->item($shop->company, fn (Company $company) => $company->only([
            'id',
            'name',
            'email',
            'phone',
            'address',
        ]));
    }
}
