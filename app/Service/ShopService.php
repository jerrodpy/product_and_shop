<?php

namespace App\Service;

use App\Http\Requests\ProductShop\AttachProductRequest;
use App\Http\Requests\Request;
use App\Http\Requests\Shop\ShopStoreRequest;
use App\Http\Requests\Shop\ShopUpdateRequest;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Repositories\ShopRepository;
use Illuminate\Support\Arr;
use InvalidArgumentException;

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

    public function createShop(ShopStoreRequest $request): void
    {
        $data = $this->injectCompany($request);
        $this->repository->create($data);
    }

    public function updateShop(ShopUpdateRequest $request, Shop $shop): void
    {
        $data = $this->injectCompany($request);
        $this->repository->update($data, $shop->id);
    }

    /**
     * @param Request $request
     *
     * @return array<string,mixed>
     *
     * @throws \Throwable
     */
    private function injectCompany(Request $request): array
    {
        $data = $request->validated();
        /** @var User $currentUser */
        $currentUser = $request->user();

        if (! $currentUser->isAdmin()) {
            $company = $currentUser->companies()->first();
            \throw_unless(
                $company,
                new InvalidArgumentException('The authorized user is not associated with the company')
            );
            $data['company_id'] = $company->id;
        }

        return $data;
    }
}
