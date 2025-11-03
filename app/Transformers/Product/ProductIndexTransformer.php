<?php

namespace App\Transformers\Product;

use App\Models\Product;
use App\Transformers\Transformer;

class ProductIndexTransformer extends Transformer
{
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
}
