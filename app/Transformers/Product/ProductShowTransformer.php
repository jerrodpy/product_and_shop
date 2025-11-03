<?php

namespace App\Transformers\Product;

use App\Models\Product;
use App\Transformers\Transformer;

class ProductShowTransformer extends Transformer
{
    /**
     * Available includes.
     *
     * @var array<int,string>
     */
    protected array $defaultIncludes = [
        'shops',
    ];

    /**
     * Transform entity.
     *
     * @param Product $product
     *
     * @return array<mixed,mixed>
     */
    public function transform($product): array
    {
        return $product->only([
            'name',
            'sku',
        ]);
    }

    /**
     * Include shops.
     *
     * @param Product $product
     *
     * @return \League\Fractal\Resource\Collection
     */
    public function includeShops(Product $product)
    {
        return $this->collection($product->shops, function ($shop) {
            return [
                'shop_id' => $shop->id,
                'shop_name' => $shop->name,
                'price' => $shop->pivot->price ?? null,
                'quantity' => $shop->pivot->quantity ?? null,
            ];
        });
    }
}
