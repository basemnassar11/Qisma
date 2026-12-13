<?php

namespace App\Models;

use Database\Factories\BillShareFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What one Member owes for one Bill, frozen when the Bill was saved.
 *
 * @property int $id
 * @property int $bill_id
 * @property int $member_id
 * @property int $bps Basis points of the Bill.
 * @property int $amount Piasters.
 */
#[Fillable(['bill_id', 'member_id', 'bps', 'amount'])]
class BillShare extends Model
{
    /** @use HasFactory<BillShareFactory> */
    use HasFactory;

    public $timestamps = false;

    /** @return BelongsTo<Bill, $this> */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    protected function casts(): array
    {
        return ['bps' => 'integer', 'amount' => 'integer'];
    }
}
