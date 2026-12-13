<?php

namespace App\Actions\Bills;

use App\Enums\SplitMode;
use App\Ledger\Ledger;
use App\Ledger\Piasters;
use App\Models\Bill;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Write path for creating or editing a Bill: resolve who participates and at what bps, allocate, freeze the Shares.
 * An edit replaces the Bill's Shares, so they are recomputed from the current split.
 * A receipt upload replaces the old one and `remove_receipt` drops it; the replaced file is deleted from the private disk.
 */
class SaveBill
{
    /**
     * @param  array<string, mixed>  $data  validated input; `amount` is a decimal string
     */
    public function __invoke(array $data, User $user, ?Bill $bill = null): Bill
    {
        $piasters = Piasters::fromDecimal(Arr::string($data, 'amount'));
        $mode = SplitMode::from(Arr::string($data, 'split_mode', SplitMode::Default->value));
        [$weights, $bps] = $this->participants($mode, $data);

        $oldReceipt = $bill?->receipt_path;
        $before = $bill?->activitySnapshot();

        $bill = DB::transaction(function () use ($data, $user, $bill, $before, $piasters, $mode, $weights, $bps) {
            $attributes = [
                ...collect($data)->only(['title', 'category', 'bill_date', 'notes', 'paid_by_member_id'])->all(),
                'amount' => $piasters,
                'split_mode' => $mode,
                ...$this->receipt($data),
            ];

            if ($bill === null) {
                $bill = Bill::create([...$attributes, 'created_by_user_id' => $user->id]);
            } else {
                $bill->update($attributes);
                $bill->shares()->delete();
            }

            foreach (Ledger::allocate($piasters, $weights) as $memberId => $share) {
                $bill->shares()->create(['member_id' => $memberId, 'bps' => $bps[$memberId], 'amount' => $share]);
            }

            $bill->logActivity($before === null ? 'created' : 'updated', $before, $bill->activitySnapshot());

            return $bill;
        });

        if ($oldReceipt !== null && $oldReceipt !== $bill->receipt_path) {
            Storage::disk('local')->delete($oldReceipt);
        }

        return $bill;
    }

    /**
     * The `receipt_path` change this save makes: a new upload, a removal, or none (key absent).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string|null>
     */
    private function receipt(array $data): array
    {
        if (($data['receipt'] ?? null) instanceof UploadedFile) {
            return ['receipt_path' => $data['receipt']->store('receipts', 'local') ?: throw new RuntimeException('The receipt could not be stored.')];
        }

        return ($data['remove_receipt'] ?? false) ? ['receipt_path' => null] : [];
    }

    /**
     * Who participates, as [weights, bps], both memberId => int in id order.
     * Weights drive the piaster allocation; bps (summing to 10000) are what each Share records.
     * Default and Custom are their own weights; Subset weighs by default bps and records them rescaled to 10000.
     *
     * @param  array<string, mixed>  $data
     * @return array{array<int, int>, array<int, int>}
     */
    private function participants(SplitMode $mode, array $data): array
    {
        $weights = match ($mode) {
            SplitMode::Default => Member::where('is_active', true)->where('default_bps', '>', 0)->pluck('default_bps', 'id')->all(),
            SplitMode::Subset => Member::whereIn('id', Arr::array($data, 'participants'))->pluck('default_bps', 'id')->all(),
            SplitMode::Custom => $this->customBps($data),
        };
        ksort($weights);

        if ($mode === SplitMode::Default && $weights === []) {
            throw ValidationException::withMessages(['amount' => __('bills.error.no_split')]);
        }
        if ($mode === SplitMode::Subset && in_array(0, $weights, true)) {
            throw ValidationException::withMessages(['participants' => __('bills.error.subset_weight')]);
        }

        return [$weights, $mode === SplitMode::Subset ? Ledger::allocate(10000, $weights) : $weights];
    }

    /**
     * Custom percentages for the chosen participants as bps; every one must be positive and the total exactly 10000.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, int>
     */
    private function customBps(array $data): array
    {
        $percentages = Arr::array($data, 'percentages');
        $bps = [];
        foreach (Arr::array($data, 'participants') as $id) {
            $bps[$id] = isset($percentages[$id]) ? Piasters::fromDecimal((string) $percentages[$id]) : 0;
        }

        if (in_array(0, $bps, true) || array_sum($bps) !== 10000) {
            throw ValidationException::withMessages([
                'percentages' => __('bills.error.custom_total', ['total' => Piasters::toDecimal(array_sum($bps))]),
            ]);
        }

        return $bps;
    }
}
