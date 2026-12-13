<?php

namespace App\Http\Requests;

use App\Ledger\Piasters;
use App\Models\Member;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSplitRulesRequest extends FormRequest
{
    public const TOTAL_BPS = 10000;

    public function authorize(): bool
    {
        return $this->user()->can('updateSplitRules', Member::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'members' => ['required', 'array', 'min:1'],
            'members.*.id' => ['required', 'integer', 'distinct', 'exists:members,id'],
            'members.*.default_bps' => ['required', 'integer', 'between:0,'.self::TOTAL_BPS],
            'members.*.is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var list<array{id: int, default_bps: int, is_active: bool}> $rows */
            $rows = $this->input('members');

            if (collect($rows)->pluck('id')->sort()->values()->all() !== Member::orderBy('id')->pluck('id')->all()) {
                $validator->errors()->add('members', __('splitRules.error.every_member'));

                return;
            }

            foreach ($rows as $i => $row) {
                if (! filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN) && (int) $row['default_bps'] !== 0) {
                    $validator->errors()->add("members.$i.default_bps", __('splitRules.error.redistribute'));
                }
            }

            $total = collect($rows)
                ->filter(fn (array $row) => filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN))
                ->sum(fn (array $row) => (int) $row['default_bps']);

            if ($total !== self::TOTAL_BPS) {
                $validator->errors()->add('members', __('splitRules.error.total', ['total' => Piasters::toDecimal($total)]));
            }
        }];
    }
}
