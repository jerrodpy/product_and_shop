<?php

namespace App\Transformers\Shop;

use App\Models\Company;
use App\Models\Shop;
use App\Transformers\Transformer;
use League\Fractal\Resource\Item;

class ShopShowTransformer extends Transformer
{
    /**
     * @var array<int,string>
     */
    protected array $defaultIncludes = [
        'company',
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
        return \array_merge($shop->only([
            'name',
            'opening_hours',
        ]), [
            'products_count' => $shop->products()->count(),
        ]);
    }

    /**
     * @param Shop $shop
     *
     * @return Item
     */
    public function includeCompany(Shop $shop): Item
    {
        return $this->item($shop->company, fn (Company $company) => $company->only([
            'name',
            'address',
        ]));
    }
}
