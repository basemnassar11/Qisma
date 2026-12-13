<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use Database\Factories\SettlementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A direct repayment from one Member to another, recorded outside the Bills.
 *
 * @property int $id
 * @property int $from_member_id
 * @property int $to_member_id
 * @property int $amount Piasters, always positive.
 * @property Carbon $settled_at
 * @property string|null $note
 * @property int|null $created_by_user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Member $from
 * @property-read Member $to
 */
#[Fillable(['from_member_id', 'to_member_id', 'amount', 'settled_at', 'note', 'created_by_user_id'])]
class Settlement extends Model
{
    /** @use HasFactory<SettlementFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /** @return BelongsTo<Member, $this> */
    public function from(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'from_member_id');
    }

    /** @return BelongsTo<Member, $this> */
    public function to(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'to_member_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Settlements dated within the calendar month "YYYY-MM".
     *
     * @param  Builder<Settlement>  $query
     */
    #[Scope]
    protected function inMonth(Builder $query, string $month): void
    {
        $start = Carbon::createFromFormat('!Y-m', $month);

        $query->whereBetween('settled_at', [$start->toDateString(), $start->endOfMonth()->toDateString()]);
    }

    /**
     * The list/report row for this Settlement; the from and to relations must be loaded.
     *
     * @return array{id: int, from: string, to: string, amount: int, settled_at: string, note: string|null}
     */
    public function toRow(): array
    {
        return [
            'id' => $this->id,
            'from' => $this->from->name,
            'to' => $this->to->name,
            'amount' => $this->amount,
            'settled_at' => $this->settled_at->toDateString(),
            'note' => $this->note,
        ];
    }

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'settled_at' => 'date:Y-m-d', // stored as a bare date so month ranges compare as strings
        ];
    }
}
