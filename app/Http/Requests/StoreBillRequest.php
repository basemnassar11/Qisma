<?php

namespace App\Http\Requests;

use App\Concerns\HasTypedFields;
use App\Enums\BillCategory;
use App\Enums\SplitMode;
use App\Ledger\Hundredths;
use App\Models\Bill;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBillRequest extends FormRequest
{
    use HasTypedFields;

    public function authorize(): bool
    {
        return $this->user()->can('create', Bill::class);
    }

    /** @return array<string, string> */
    protected function typedFields(): array
    {
        return ['amount' => Hundredths::AMOUNT_RULE, 'percentages.*' => Hundredths::PERCENT_RULE];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::enum(BillCategory::class)],
            'amount' => ['required'],
            'bill_date' => ['required', 'date_format:Y-m-d'],
            'paid_by_member_id' => ['required', 'integer', Rule::exists('members', 'id')],
            'notes' => ['nullable', 'string', 'max:2000'],
            // Image or PDF up to 5 MB (KB here). SVG is left out on purpose: it can carry script.
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'remove_receipt' => ['sometimes', 'boolean'],
            // Absent means Default. Subset and Custom name their participants; Custom adds a percentage for each.
            'split_mode' => ['sometimes', Rule::enum(SplitMode::class)],
            'participants' => ['required_if:split_mode,subset,custom', 'array'],
            'participants.*' => ['integer', 'distinct', Rule::exists('members', 'id')],
            'percentages' => ['required_if:split_mode,custom', 'array'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.regex' => __('bills.error.amount'),
            'percentages.*' => __('bills.error.percentage'),
            'participants.*' => __('bills.error.participant'),
        ];
    }
}
