<?php

namespace App\Criteria;

use Illuminate\Database\Eloquent\Builder;
use Prettus\Repository\Contracts\CriteriaInterface;
use Prettus\Repository\Contracts\RepositoryInterface;

class ProductFilterCriteria implements CriteriaInterface
{
    /**
     * @param array<string, mixed> $filters
     */
    public function __construct(private array $filters)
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
        $model = $model->with('shops');

        if (! empty($this->filters['name'])) {
            $model = $model->where('name', 'like', '%'.$this->filters['name'].'%');
        }

        if (! empty($this->filters['price_from']) || ! empty($this->filters['price_to'])) {
            $priceMin = $this->filters['price_from'] ?? null;
            $priceMax = $this->filters['price_to'] ?? null;

            $model = $model->whereHas('shops', function (Builder $query) use ($priceMin, $priceMax) {
                if (! empty($priceMin)) {
                    $query->where('product_shop.price', '>=', $priceMin);
                }

                if (! empty($priceMax)) {
                    $query->where('product_shop.price', '<=', $priceMax);
                }
            });
        }

        return $model;
    }
}
