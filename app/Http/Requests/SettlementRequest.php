<?php

namespace App\Http\Requests;

use App\Ledger\Piasters;
use Illuminate\Foundation\Http\FormRequest;

/** Validates a Settlement for both create and update (authorization is done by the controller). */
class SettlementRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'from_member_id' => ['required', 'integer', 'exists:members,id'],
            'to_member_id' => ['required', 'integer', 'exists:members,id', 'different:from_member_id'],
            // Decimal string, at most two decimals, strictly positive; never touches floats.
            'amount' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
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
        $data['amount'] = Piasters::fromDecimal((string) $this->input('amount'));

        return $data;
    }
}
