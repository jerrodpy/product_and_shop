<?php

namespace App\Http\Requests\Shop;

use App\DTO\OpeningHours;
use App\Enums\DayOfWeekEnum;
use App\Http\Requests\Request;
use Illuminate\Validation\Rule;

class ShopUpdateRequest extends Request
{
    /**
     * @return array<string,array<mixed,mixed>>
     */
    public function rules(): array
    {
        $currentUser = $this->user();

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('shops')->ignore($this->shop),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
            ],
            'active_flag' => [
                'nullable',
                'boolean',
            ],
            'opening_hours' => [
                'nullable',
                'array',
            ],
            'opening_hours.*.'.OpeningHours::day => [
                'required',
                'string',
                Rule::enum(DayOfWeekEnum::class),
            ],
            'opening_hours.*.'.OpeningHours::from => [
                'nullable',
                'date_format:H:i',
                'required_with:opening_hours.*.'.OpeningHours::to,
            ],
            'opening_hours.*.'.OpeningHours::to => [
                'nullable',
                'date_format:H:i',
                'required_with:opening_hours.*.'.OpeningHours::from,
                'after:opening_hours.*.'.OpeningHours::from,
            ],
            'company_id' => [
                Rule::requiredIf($currentUser && $currentUser->isAdmin()),
                'integer',
                'exists:companies,id',
            ],
        ];
    }
}
