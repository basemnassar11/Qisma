<?php

namespace App\Http\Requests;

use App\Enums\BillCategory;
use App\Enums\SplitMode;
use App\Ledger\Hundredths;
use App\Models\Bill;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Bill::class);
    }

    /** Arabic-keyboard digits in the amount and custom percentages become ASCII before validation. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('amount'))) {
            $this->merge(['amount' => Hundredths::normalize($this->input('amount'))]);
        }

        if (is_array($this->input('percentages'))) {
            $this->merge(['percentages' => array_map(
                fn ($value) => is_string($value) ? Hundredths::normalize($value) : $value,
                $this->input('percentages'),
            )]);
        }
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
            'amount' => ['required', 'string', 'regex:'.Hundredths::AMOUNT_RULE],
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
            'percentages.*' => ['string', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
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
