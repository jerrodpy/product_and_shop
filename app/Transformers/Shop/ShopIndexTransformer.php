<?php

namespace App\Transformers\Shop;

use App\Models\Shop;
use App\Transformers\Transformer;

class ShopIndexTransformer extends Transformer
{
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
}
