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

    /** Every rule here is a lenient filter: a value that fails it is dropped, so the page falls back to its default instead of erroring. */
    protected function prepareForValidation(): void
    {
        foreach ($this->rules() as $field => $rules) {
            if (validator($this->only($field), [$field => $rules])->fails()) {
                $this->merge([$field => null]);
            }
        }
    }

    /** The validated month, or the current one. */
    public function month(): string
    {
        return $this->validated('month') ?? now()->format('Y-m');
    }
}
