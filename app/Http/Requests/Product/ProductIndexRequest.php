<?php

namespace App\Http\Requests\Product;

use App\Http\Requests\Request;

class ProductIndexRequest extends Request
{
    /**
     * @return array<string,array<mixed,mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'nullable',
                'string',
                'max:255',
            ],
            'price_from' => [
                'nullable',
                'integer',
                'min:0',
            ],
            'price_to' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }
}
