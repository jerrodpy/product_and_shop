<?php

namespace App\Http\Controllers;

use App\Criteria\OwnedResourcesCriteria;
use App\Enums\PolicyAbilityEnum;
use App\Http\Requests\Shop\ShopStoreRequest;
use App\Http\Requests\Shop\ShopUpdateRequest;
use App\Models\Shop;
use App\Repositories\ShopRepository;
use App\Service\ShopService;
use App\Transformers\Shop\ShopIndexTransformer;
use App\Transformers\Shop\ShopShowTransformer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Prettus\Repository\Exceptions\RepositoryException;
use Prettus\Validator\Exceptions\ValidatorException;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;

class ShopController extends Controller
{
    /**
     * @param ShopRepository $repository
     * @param ShopService $shopService
     */
    public function __construct(protected ShopRepository $repository, protected readonly ShopService $shopService)
    {
    }

    /**
     * @param ShopStoreRequest $request
     *
     * @return JsonResponse
     *
     * @throws BindingResolutionException
     * @throws ValidatorException
     */
    public function store(ShopStoreRequest $request): JsonResponse
    {
        $this->authorize(PolicyAbilityEnum::create, Shop::class);
        $this->repository->create($request->validated());

        return $this->responseNoContent();
    }

    /**
     * @param ShopUpdateRequest $request
     * @param Shop $shop
     *
     * @return JsonResponse
     *
     * @throws BindingResolutionException
     * @throws ValidatorException
     */
    public function update(ShopUpdateRequest $request, Shop $shop): JsonResponse
    {
        $this->authorize(PolicyAbilityEnum::update, $shop);
        $this->repository->update($request->validated(), $shop->id);

        return $this->responseNoContent();
    }

    /**
     * @param Shop $shop
     *
     * @return JsonResponse
     *
     * @throws BindingResolutionException
     * @throws RepositoryException
     */
    public function show(Shop $shop): JsonResponse
    {
        $this->authorize(PolicyAbilityEnum::view, $shop);

        $shop = $this->repository
            ->with(['company', 'createdBy'])
            ->setTransformer(ShopShowTransformer::class)
            ->parserResult($shop);

        return $this->responseData($shop);
    }

    /**
     * @param Request $request
     *
     * @return JsonResponse
     *
     * @throws AuthorizationException
     * @throws RepositoryException
     * @throws BindingResolutionException
     * @throws BadRequestException
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize(PolicyAbilityEnum::viewAny, Shop::class);
        $user = $request->user() ?? throw new BadRequestException('User not found');

        $companies = $this->repository
            ->with(['company', 'createdBy', 'products'])
            ->pushCriteria(new OwnedResourcesCriteria($user))
            ->setTransformer(ShopIndexTransformer::class)
            ->paginate();

        return $this->responseData($companies);
    }

    /**
     * @param Shop $shop
     *
     * @return JsonResponse
     *
     * @throws BindingResolutionException
     */
    public function destroy(Shop $shop): JsonResponse
    {
        $this->authorize(PolicyAbilityEnum::delete, $shop);
        $this->repository->delete($shop->id);

        return $this->responseNoContent();
    }
}
