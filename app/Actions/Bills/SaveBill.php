<?php

namespace App\Actions\Bills;

use App\Enums\SplitMode;
use App\Ledger\Ledger;
use App\Models\Bill;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Write path for creating or editing a Bill: resolve who participates and at what bps, allocate, freeze the Shares.
 * An edit replaces the Bill's Shares, reallocated with the stored percentages unless the mode or participants change (ADR 0002).
 * A receipt upload replaces the old one and `remove_receipt` drops it; the replaced file is deleted from the private disk.
 */
class SaveBill
{
    /**
     * @param  array<string, mixed>  $data  validated input; `amount` is piasters and `percentages` are basis points (see HasTypedFields)
     */
    public function __invoke(array $data, User $user, ?Bill $bill = null): Bill
    {
        $piasters = Arr::integer($data, 'amount');
        $mode = SplitMode::from(Arr::string($data, 'split_mode', SplitMode::Default->value));
        $bps = BillForm::participantBps($mode, $data, $bill);

        $oldReceipt = $bill?->receipt_path;
        $before = $bill?->activitySnapshot();

        $bill = DB::transaction(function () use ($data, $user, $bill, $before, $piasters, $mode, $bps) {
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

            foreach (Ledger::allocate($piasters, $bps) as $memberId => $share) {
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
}
