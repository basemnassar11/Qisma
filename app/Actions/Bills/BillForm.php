<?php

namespace App\Actions\Bills;

use App\Enums\SplitMode;
use App\Ledger\Hundredths;
use App\Ledger\Ledger;
use App\Ledger\SplitException;
use App\Models\Bill;
use App\Models\Member;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Both directions of the Bill form: the Members and a saved Bill's values it is built from (encode),
 * and the form input turned into each participant's basis points (decode).
 */
/** @phpstan-import-type FrozenSplit from Ledger */
class BillForm
{
    /** @return Collection<int, Member> the Members the create and edit pages offer. */
    public static function members(): Collection
    {
        return Member::orderBy('id')->get(['id', 'name', 'is_active', 'default_bps']);
    }

    /**
     * A Bill's values for the edit page, in the format the form posts back.
     *
     * @return array<string, mixed>
     */
    public static function values(Bill $bill): array
    {
        return [
            'id' => $bill->id,
            'title' => $bill->title,
            'category' => $bill->category,
            'amount' => Hundredths::toDecimal($bill->amount),
            'bill_date' => $bill->bill_date->toDateString(),
            'paid_by_member_id' => $bill->paid_by_member_id,
            'notes' => $bill->notes,
            'split_mode' => $bill->split_mode,
            // The percentages the edit page's preview keeps while the mode and participants are unchanged; Custom sends its own.
            'frozen_bps' => self::frozen($bill)['bps'] ?? [],
            // Default bills have no chosen participants; the form starts from everyone active.
            'participants' => $bill->split_mode === SplitMode::Default ? [] : $bill->shares->pluck('member_id'),
            'percentages' => $bill->split_mode === SplitMode::Custom
                ? $bill->shares->mapWithKeys(fn ($share) => [$share->member_id => Hundredths::toDecimal($share->bps)])
                : [],
        ];
    }

    /**
     * Each participant's bps (memberId => bps, id order) from the Ledger's Split Mode rules; a rejected split becomes a validation error.
     *
     * @param  array<string, mixed>  $data  validated input
     * @param  Bill|null  $bill  the Bill being edited: its stored percentages are kept unless the mode or participants change
     * @return array<int, int>
     */
    public static function participantBps(SplitMode $mode, array $data, ?Bill $bill = null): array
    {
        $members = Member::all()->mapWithKeys(fn (Member $m) => [$m->id => ['default_bps' => $m->default_bps, 'is_active' => $m->is_active]])->all();
        $participants = array_values(array_map('intval', Arr::array($data, 'participants', [])));
        $custom = Arr::array($data, 'percentages', []);

        try {
            return Ledger::splitBps($mode, $members, $participants, $custom, $bill ? self::frozen($bill) : null);
        } catch (SplitException $e) {
            throw ValidationException::withMessages([$e->field => __($e->key, $e->replace)]);
        }
    }

    /**
     * A Default or Subset Bill's stored mode and percentages (memberId => bps), frozen when it was saved; null for Custom, which sends its own.
     *
     * @return FrozenSplit|null
     */
    private static function frozen(Bill $bill): ?array
    {
        return $bill->split_mode === SplitMode::Custom ? null : [
            'mode' => $bill->split_mode,
            'bps' => $bill->shares->sortBy('member_id')->pluck('bps', 'member_id')->all(),
        ];
    }
}
