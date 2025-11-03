<?php

namespace App\Http\Requests\ProductShop;

use App\Http\Requests\Request;

class UpdateProductRequest extends Request
{
    /**
     * @return array<string,array<mixed,mixed>>
     */
    public function rules(): array
    {
        return [
            'price' => [
                'nullable',
                'integer',
            ],
            'quantity' => [
                'nullable',
                'integer',
            ],
            'availability' => [
                'nullable',
                'boolean',
            ],
        ];
    }
}
