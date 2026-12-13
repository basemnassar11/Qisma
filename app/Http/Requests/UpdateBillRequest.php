<?php

namespace App\Http\Requests;

/** Same fields and rules as creating; only the creator or an admin may edit. */
class UpdateBillRequest extends StoreBillRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('bill'));
    }
}
