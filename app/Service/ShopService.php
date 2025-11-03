<?php

namespace App\Service;

use App\Http\Requests\ProductShop\AttachProductRequest;
use App\Models\Product;
use App\Models\Shop;
use App\Repositories\ShopRepository;
use Illuminate\Support\Arr;

class ShopService
{
    /**
     * @param ShopRepository $repository
     *
     * @return void
     */
    public function __construct(
        protected readonly ShopRepository $repository
    ) {
    }

    public function attachProduct(Shop $shop, AttachProductRequest $request): void
    {
        $product = $request->validated();
        $existingProducts = $shop->products()->get()->keyBy('id');
        $productId = Arr::get($product, 'product_id');
        $quantity = Arr::get($product, 'quantity');

        /** @var Product $existingProduct */
        $existingProduct = $existingProducts->get($productId);

        if ($existingProducts->has($productId) && $existingProduct->pivot) {
            $currentQuantity = $existingProduct->pivot->quantity;
            $shop->products()->updateExistingPivot($productId, [
                'quantity' => $currentQuantity + $quantity,
            ]);
            //todo fields price, availability will not be updated if we link a product that is already linked to this shop
        } else {
            $shop->products()->attach($productId, [
                'quantity' => $quantity,
                'price' => Arr::get($product, 'price'),
                'availability' => Arr::get($product, 'availability', true),
            ]);
        }
    }
}
