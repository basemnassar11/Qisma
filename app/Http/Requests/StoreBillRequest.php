<?php

namespace App\Http\Requests;

use App\Enums\BillCategory;
use App\Models\Bill;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Bill::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::enum(BillCategory::class)],
            // Positive decimal string, up to 8 integer digits and 2 decimals; parsed to piasters without floats.
            'amount' => ['required', 'string', 'regex:/^(?!0+(\.0+)?$)\d{1,8}(\.\d{1,2})?$/'],
            'bill_date' => ['required', 'date_format:Y-m-d'],
            'paid_by_member_id' => ['required', 'integer', Rule::exists('members', 'id')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['amount.regex' => __('bills.error.amount')];
    }
}
