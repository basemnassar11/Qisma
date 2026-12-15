<?php

namespace App\Http\Requests;

use App\Queries\Period;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/** The Period filter shared by every Period-scoped page: `from`/`to` ("Y-m-d", inclusive) or the legacy `month` ("Y-m"). */
class PeriodFilterRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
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

    /** `from`–`to` when both are valid and in order, else the `month`, else the current month. */
    public function period(): Period
    {
        $from = $this->validated('from');
        $to = $this->validated('to');

        if ($from && $to && $from <= $to) {
            return new Period(CarbonImmutable::parse($from), CarbonImmutable::parse($to));
        }

        return Period::month($this->validated('month') ?? now()->format('Y-m'));
    }
}
