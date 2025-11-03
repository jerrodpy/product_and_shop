<?php

namespace App\Http\Controllers;

use App\Criteria\OwnedResourcesCriteria;
use App\Criteria\ProductFilterCriteria;
use App\Enums\PolicyAbilityEnum;
use App\Http\Requests\Product\ProductIndexRequest;
use App\Http\Requests\Product\ProductStoreRequest;
use App\Http\Requests\Product\ProductUpdateRequest;
use App\Models\Product;
use App\Repositories\ProductRepository;
use App\Transformers\Product\ProductIndexTransformer;
use App\Transformers\Product\ProductOfShopsTransformer;
use App\Transformers\Product\ProductShowTransformer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\JsonResponse;
use Prettus\Repository\Exceptions\RepositoryException;
use Prettus\Validator\Exceptions\ValidatorException;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;

class ProductController extends Controller
{
    /**
     * @param ProductRepository $repository
     *
     * @return void
     */
    public function __construct(protected ProductRepository $repository)
    {
    }

    /**
     * @param ProductStoreRequest $request
     *
     * @return JsonResponse
     *
     * @throws BindingResolutionException
     * @throws ValidatorException
     */
    public function store(ProductStoreRequest $request): JsonResponse
    {
        $this->authorize(PolicyAbilityEnum::create, Product::class);
        $this->repository->create($request->validated());

        return $this->responseNoContent();
    }

    /**
     * @param ProductUpdateRequest $request
     * @param Product $product
     *
     * @return JsonResponse
     *
     * @throws BindingResolutionException
     * @throws ValidatorException
     */
    public function update(ProductUpdateRequest $request, Product $product): JsonResponse
    {
        $this->authorize(PolicyAbilityEnum::update, $product);
        $this->repository->update($request->validated(), $product->id);

        return $this->responseNoContent();
    }

    /**
     * @param Product $product
     *
     * @return JsonResponse
     *
     * @throws BindingResolutionException
     * @throws RepositoryException
     */
    public function show(Product $product): JsonResponse
    {
        $this->authorize(PolicyAbilityEnum::view, $product);

        $product = $this->repository
            ->with(['createdBy'])
            ->setTransformer(ProductShowTransformer::class)
            ->parserResult($product);

        return $this->responseData($product);
    }

    /**
     * @param ProductIndexRequest $request
     *
     * @return JsonResponse
     *
     * @throws AuthorizationException
     * @throws RepositoryException
     * @throws BindingResolutionException
     * @throws BadRequestException
     */
    public function index(ProductIndexRequest $request): JsonResponse
    {
        $this->authorize(PolicyAbilityEnum::viewAny, Product::class);
        $user = $request->user() ?? throw new BadRequestException('User not found');
        $filters = $request->validated();

        //todo It's possible to associate a product created by another user with a store, however,
        // such a record will be filtered out/excluded from the query results based on the OwnedResourcesCriteria.

        $companies = $this->repository
            ->pushCriteria(new OwnedResourcesCriteria($user))
            ->pushCriteria(new ProductFilterCriteria($filters))
            ->setTransformer(ProductIndexTransformer::class)
            ->paginate();

        return $this->responseData($companies);
    }

    /**
     * @param Product $product
     *
     * @return JsonResponse
     *
     * @throws BindingResolutionException
     */
    public function destroy(Product $product): JsonResponse
    {
        $this->authorize(PolicyAbilityEnum::delete, $product);
        $this->repository->delete($product->id);

        return $this->responseNoContent();
    }

    /**
     * @param Product $product
     *
     * @return JsonResponse
     *
     * @throws BindingResolutionException
     */
    public function productByStores(Product $product): JsonResponse
    {
        $product->load([
            'shops.company',
            'shops.createdBy',
        ]);

        $data = $this->transformCollection($product->shops, ProductOfShopsTransformer::class);

        return $this->responseData($data);
    }
}
