<?php

namespace App\Http\Requests\Product;

use App\Http\Requests\Request;
use Illuminate\Validation\Rule;

class ProductUpdateRequest extends Request
{
    /**
     * @return array<string,array<mixed,mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'string',
                'max:255',
            ],
            'sku' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('products')->ignore($this->product),
            ],
        ];
    }
}
