<?php

namespace App\Transformers\Product;

use App\Models\Product;
use League\Fractal\TransformerAbstract;

class ProductsInShopTransformer extends TransformerAbstract
{
    /**
     * Transform entity.
     *
     * @param Product $product
     *
     * @return array<mixed,mixed>
     */
    public function transform(Product $product): array
    {
        $data = [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'price' => null,
            'quantity' => null,
            'availability' => null,
        ];

        if ($product->pivot) {
            $data['price'] = $product->pivot->price;
            $data['quantity'] = $product->pivot->quantity;
            $data['availability'] = (bool) $product->pivot->availability;
        }

        return $data;
    }
}
