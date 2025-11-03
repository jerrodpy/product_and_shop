<?php

namespace App\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Prettus\Repository\Contracts\CriteriaInterface;
use Prettus\Repository\Contracts\RepositoryInterface;

class ProductsByShopCriteria implements CriteriaInterface
{
    public function __construct(protected readonly int $shopId)
    {
    }

    /**
     * Apply criteria in query repository.
     *
     * @param mixed $model
     * @param RepositoryInterface $repository
     *
     * @return Builder<\Illuminate\Database\Eloquent\Model>
     */
    public function apply($model, RepositoryInterface $repository)
    {
        return $model->whereHas('shops', function ($query) {
            $query->where('shops.id', $this->shopId);
        });
    }
}
