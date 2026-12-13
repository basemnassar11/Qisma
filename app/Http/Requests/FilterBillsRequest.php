<?php

namespace App\Http\Requests;

use App\Enums\BillCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterBillsRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'category' => ['nullable', Rule::enum(BillCategory::class)],
        ];
    }
}
