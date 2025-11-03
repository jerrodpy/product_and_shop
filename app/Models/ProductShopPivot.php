<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property float $price
 * @property int $quantity
 * @property int $availability
 */
class ProductShopPivot extends Pivot
{
}
