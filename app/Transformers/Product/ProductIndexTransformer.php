<?php

namespace App\Transformers\Product;

use App\Models\Product;
use App\Models\User;
use App\Transformers\Transformer;
use League\Fractal\Resource\Item;

class ProductIndexTransformer extends Transformer
{
    /**
     * @var array<int,string>
     */
    protected array $defaultIncludes = [
        'createdBy',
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
            'id',
            'name',
            'sku',
        ]);
    }

    /**
     * @param Product $product
     *
     * @return Item
     */
    public function includeCreatedBy(Product $product): Item
    {
        return $this->item($product->createdBy, fn (User $user) => $user->only([
            'id',
            'first_name',
            'last_name',
            'email',
        ]));
    }
}
