<?php

namespace App\Http\Requests;

use App\Enums\BillCategory;
use Illuminate\Validation\Rule;

class FilterBillsRequest extends MonthFilterRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'category' => ['nullable', Rule::enum(BillCategory::class)],
        ];
    }
}
