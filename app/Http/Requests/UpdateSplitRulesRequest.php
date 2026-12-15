<?php

namespace App\Http\Requests;

use App\Ledger\Ledger;
use App\Models\Member;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSplitRulesRequest extends FormRequest
{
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
            'members.*.default_bps' => ['required', 'integer', 'between:0,'.Ledger::FULL_BPS],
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

            $members = array_map(fn (array $row) => [
                'id' => (int) $row['id'],
                'default_bps' => (int) $row['default_bps'],
                'is_active' => filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN),
            ], $rows);

            foreach (Ledger::splitRuleErrors($members) as $error) {
                $validator->errors()->add($error['field'], __($error['key'], $error['replace']));
            }
        }];
    }
}
