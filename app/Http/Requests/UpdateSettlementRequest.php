<?php

namespace App\Http\Requests;

/** Same fields and rules as creating; only the creator or an admin may edit. */
class UpdateSettlementRequest extends StoreSettlementRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('settlement'));
    }
}
