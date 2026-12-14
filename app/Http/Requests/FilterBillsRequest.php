<?php

namespace App\Http\Requests;

use App\Enums\BillCategory;
use Illuminate\Validation\Rule;

class FilterBillsRequest extends MonthFilterRequest
{
    /** An unknown category is dropped, so the page shows all categories. */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if (validator($this->only('category'), ['category' => ['nullable', Rule::enum(BillCategory::class)]])->fails()) {
            $this->merge(['category' => null]);
        }
    }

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
