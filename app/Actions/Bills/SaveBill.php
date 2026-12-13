<?php

namespace App\Actions\Bills;

use App\Enums\SplitMode;
use App\Ledger\Ledger;
use App\Ledger\Piasters;
use App\Models\Bill;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Write path for creating or editing a Bill: resolve who participates and at what bps, allocate, freeze the Shares.
 * An edit replaces the Bill's Shares, so they are recomputed from the current split.
 * Subset and Custom splits plug in at participants().
 */
class SaveBill
{
    /**
     * @param  array<string, mixed>  $data  validated input; `amount` is a decimal string
     */
    public function __invoke(array $data, User $user, ?Bill $bill = null): Bill
    {
        $piasters = Piasters::fromDecimal(Arr::string($data, 'amount'));
        $bps = $this->participants(SplitMode::Default);

        return DB::transaction(function () use ($data, $user, $bill, $piasters, $bps) {
            $attributes = [
                ...collect($data)->only(['title', 'category', 'bill_date', 'notes', 'paid_by_member_id'])->all(),
                'amount' => $piasters,
                'split_mode' => SplitMode::Default,
            ];

            if ($bill === null) {
                $bill = Bill::create([...$attributes, 'created_by_user_id' => $user->id]);
            } else {
                $bill->update($attributes);
                $bill->shares()->delete();
            }

            foreach (Ledger::allocate($piasters, $bps) as $memberId => $share) {
                $bill->shares()->create(['member_id' => $memberId, 'bps' => $bps[$memberId], 'amount' => $share]);
            }

            return $bill;
        });
    }

    /**
     * memberId => bps for the Bill's participants.
     *
     * @return array<int, int>
     */
    private function participants(SplitMode $mode): array
    {
        // ponytail: only Default exists so far; Subset/Custom branch on $mode here.
        $bps = Member::where('is_active', true)->where('default_bps', '>', 0)
            ->orderBy('id')->pluck('default_bps', 'id')->all();

        if ($bps === []) {
            throw ValidationException::withMessages(['amount' => __('bills.error.no_split')]);
        }

        return $bps;
    }
}
