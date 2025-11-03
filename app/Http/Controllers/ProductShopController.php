<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductShop\AttachProductRequest;
use App\Http\Requests\ProductShop\UpdateProductRequest;
use App\Models\Product;
use App\Models\Shop;
use App\Repositories\ShopRepository;
use App\Service\ShopService;
use App\Transformers\Product\ProductsInShopTransformer;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\JsonResponse;

class ProductShopController extends Controller
{
    /**
     * @param ShopRepository $repository
     * @param ShopService $shopService
     */
    public function __construct(protected ShopRepository $repository, protected readonly ShopService $shopService)
    {
    }

    /**
     * @param Shop $shop
     *
     * @return JsonResponse
     *
     * @throws BindingResolutionException
     */
    public function index(Shop $shop): JsonResponse
    {
        $data = $this->transformCollection($shop->products, ProductsInShopTransformer::class);

        return $this->responseData($data);
    }

    /**
     * @param AttachProductRequest $request
     * @param Shop $shop
     *
     * @return JsonResponse
     *
     * @throws BindingResolutionException
     */
    public function store(AttachProductRequest $request, Shop $shop)
    {
        $this->shopService->attachProduct($shop, $request);

        return $this->responseNoContent();
    }

    /**
     * @param UpdateProductRequest $request
     * @param Shop $shop
     * @param Product $product
     *
     * @return JsonResponse
     *
     * @throws BindingResolutionException
     */
    public function update(UpdateProductRequest $request, Shop $shop, Product $product): JsonResponse
    {
        $data = $request->validated();
        $shop->products()->updateExistingPivot($product->id, $data);

        return $this->responseNoContent();
    }

    /**
     * @param Shop $shop
     * @param Product $product
     *
     * @return JsonResponse
     *
     * @throws BindingResolutionException
     */
    public function destroy(Shop $shop, Product $product): JsonResponse
    {
        $shop->products()->detach($product->id);

        return $this->responseNoContent();
    }
}
