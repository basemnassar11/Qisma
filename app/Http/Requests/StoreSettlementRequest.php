<?php

namespace App\Http\Requests;

use App\Ledger\Hundredths;
use App\Models\Settlement;
use Illuminate\Foundation\Http\FormRequest;

/** Validates and authorizes creating a Settlement; editing extends it. */
class StoreSettlementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Settlement::class);
    }

    /** Arabic-keyboard digits in the amount become ASCII before validation. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('amount'))) {
            $this->merge(['amount' => Hundredths::normalize($this->input('amount'))]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'from_member_id' => ['required', 'integer', 'exists:members,id'],
            'to_member_id' => ['required', 'integer', 'exists:members,id', 'different:from_member_id'],
            // Positive decimal string, up to two decimals; never touches floats.
            'amount' => ['required', 'regex:'.Hundredths::AMOUNT_RULE],
            'settled_at' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * The validated Settlement columns, with the amount converted to integer piasters.
     *
     * @return array<string, mixed>
     */
    public function settlementData(): array
    {
        $data = $this->safe()->except('amount');
        $data['amount'] = Hundredths::fromDecimal((string) $this->input('amount'));

        return $data;
    }
}
