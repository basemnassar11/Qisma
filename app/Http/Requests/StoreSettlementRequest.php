<?php

namespace App\Http\Requests;

use App\Concerns\HasTypedFields;
use App\Ledger\Hundredths;
use App\Models\Settlement;
use Illuminate\Foundation\Http\FormRequest;

/** Validates and authorizes creating a Settlement; editing extends it. */
class StoreSettlementRequest extends FormRequest
{
    use HasTypedFields;

    public function authorize(): bool
    {
        return $this->user()->can('create', Settlement::class);
    }

    /** @return array<string, string> */
    protected function typedFields(): array
    {
        return ['amount' => Hundredths::AMOUNT_RULE];
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'from_member_id' => ['required', 'integer', 'exists:members,id'],
            'to_member_id' => ['required', 'integer', 'exists:members,id', 'different:from_member_id'],
            'amount' => ['required'],
            'settled_at' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
