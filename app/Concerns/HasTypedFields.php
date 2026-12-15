<?php

namespace App\Concerns;

use App\Ledger\Hundredths;
use Illuminate\Support\Arr;

/**
 * Typed money and percentage fields on a form request, declared once in `typedFields()`
 * (`'amount' => 'money'`, `'percentages.*' => 'percent'`). For each declared field this normalizes
 * Arabic-Indic/Persian digits and `٫` before validation, adds the matching Hundredths rule, and makes
 * `validated()` return integers (piasters for money, basis points for percent), so nothing downstream parses decimals.
 */
trait HasTypedFields
{
    /** @return array<string, 'money'|'percent'> field => kind; `parent.*` covers every entry of an array field */
    abstract protected function typedFields(): array;

    protected function prepareForValidation(): void
    {
        foreach (array_keys($this->typedFields()) as $field) {
            $top = explode('.', $field)[0];
            $value = $this->input($top);

            if (is_string($value)) {
                $this->merge([$top => Hundredths::normalize($value)]);
            } elseif (is_array($value) && str_ends_with($field, '.*')) {
                $this->merge([$top => array_map(fn ($v) => is_string($v) ? Hundredths::normalize($v) : $v, $value)]);
            }
        }
    }

    /** @return array<string, mixed> */
    protected function validationRules(): array
    {
        $rules = parent::validationRules();

        foreach ($this->typedFields() as $field => $kind) {
            $regex = $kind === 'money' ? Hundredths::AMOUNT_RULE : Hundredths::PERCENT_RULE;
            $rules[$field] = [...Arr::wrap($rules[$field] ?? []), 'string', 'regex:'.$regex];
        }

        return $rules;
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated();

        foreach (array_keys($this->typedFields()) as $field) {
            if (str_ends_with($field, '.*')) {
                $parent = substr($field, 0, -2);
                if (is_array($values = Arr::get($data, $parent))) {
                    Arr::set($data, $parent, array_map(fn ($v) => Hundredths::fromDecimal($v), $values));
                }
            } elseif (Arr::has($data, $field)) {
                Arr::set($data, $field, Hundredths::fromDecimal(Arr::get($data, $field)));
            }
        }

        return data_get($data, $key, $default);
    }
}
