<?php

namespace App\Http\Requests\ProductShop;

use App\Http\Requests\Request;

class AttachProductRequest extends Request
{
    /**
     * @return array<string,array<mixed,mixed>>
     */
    public function rules(): array
    {
        return [
            'product_id' => [
                'required',
                'integer',
                'exists:products,id',
            ],
            'price' => [
                'required',
                'integer',
            ],
            'quantity' => [
                'required',
                'integer',
            ],
            'availability' => [
                'nullable',
                'boolean',
            ],
        ];
    }
}
