<?php

namespace App\Actions\Bills;

use App\Enums\SplitMode;
use App\Ledger\Hundredths;
use App\Ledger\Ledger;
use App\Ledger\SplitException;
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
        $piasters = Hundredths::fromDecimal(Arr::string($data, 'amount'));
        $mode = SplitMode::from(Arr::string($data, 'split_mode', SplitMode::Default->value));
        $bps = $this->participants($mode, $data);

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

    /**
     * Each participant's bps (memberId => bps, id order) from the Ledger's Split Mode rules; a rejected split becomes a validation error.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, int>
     */
    private function participants(SplitMode $mode, array $data): array
    {
        $members = Member::all()->mapWithKeys(fn (Member $m) => [$m->id => ['default_bps' => $m->default_bps, 'is_active' => $m->is_active]])->all();
        $participants = array_values(array_map('intval', Arr::array($data, 'participants', [])));
        $percentages = Arr::array($data, 'percentages', []);
        $custom = [];
        foreach ($participants as $id) {
            $custom[$id] = isset($percentages[$id]) ? Hundredths::fromDecimal((string) $percentages[$id]) : 0;
        }

        try {
            return Ledger::splitBps($mode, $members, $participants, $custom);
        } catch (SplitException $e) {
            throw ValidationException::withMessages([$e->field => __($e->key, $e->replace)]);
        }
    }
}
