<?php

namespace App\Transformers\Shop;

use App\Models\Company;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Transformers\Transformer;
use League\Fractal\Resource\Item;

class ShopIndexTransformer extends Transformer
{
    /**
     * @var array<int,string>
     */
    protected array $defaultIncludes = [
        'company',
        'createdBy',
        'products',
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
            'flag',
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

    /**
     * @param Shop $shop
     *
     * @return \League\Fractal\Resource\Collection
     */
    public function includeProducts(Shop $shop): \League\Fractal\Resource\Collection
    {
        return $this->collection($shop->products, function (Product $product) {
            $data = [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
            ];

            if ($product->pivot) {
                $data['price'] = $product->pivot->price;
                $data['quantity'] = $product->pivot->quantity;
                $data['availability'] = (bool) $product->pivot->availability;
            }

            return $data;
        });
    }
}
