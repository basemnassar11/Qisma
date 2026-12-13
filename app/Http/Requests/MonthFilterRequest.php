<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Optional `month` ("Y-m", the Period) filter shared by every month-scoped page. */
class MonthFilterRequest extends FormRequest
{
    public const MONTH_RULES = ['nullable', 'date_format:Y-m'];

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['month' => self::MONTH_RULES];
    }

    /** The validated month, or the current one. */
    public function month(): string
    {
        return $this->validated('month') ?? now()->format('Y-m');
    }
}
