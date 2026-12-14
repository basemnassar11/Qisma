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

    /** A malformed month is dropped, so the page opens on the current Period instead of an error. */
    protected function prepareForValidation(): void
    {
        if (validator($this->only('month'), ['month' => self::MONTH_RULES])->fails()) {
            $this->merge(['month' => null]);
        }
    }

    /** The validated month, or the current one. */
    public function month(): string
    {
        return $this->validated('month') ?? now()->format('Y-m');
    }
}
