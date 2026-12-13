<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use App\Enums\BillCategory;
use App\Enums\SplitMode;
use Database\Factories\BillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A cost paid by one Member for the family, divided into frozen Shares.
 *
 * @property int $id
 * @property string $title
 * @property BillCategory $category
 * @property int $amount Piasters, always > 0.
 * @property Carbon $bill_date
 * @property string|null $notes
 * @property string|null $receipt_path Path on the private `local` disk.
 * @property int $paid_by_member_id
 * @property SplitMode $split_mode
 * @property int|null $created_by_user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Member $payer
 * @property-read User|null $creator
 * @property-read Collection<int, BillShare> $shares
 */
#[Fillable(['title', 'category', 'amount', 'bill_date', 'notes', 'receipt_path', 'paid_by_member_id', 'split_mode', 'created_by_user_id'])]
class Bill extends Model
{
    /** @use HasFactory<BillFactory> */
    use HasFactory, SoftDeletes;

    use LogsActivity {
        activitySnapshot as baseActivitySnapshot;
    }

    /** @return BelongsTo<Member, $this> */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'paid_by_member_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return HasMany<BillShare, $this> */
    public function shares(): HasMany
    {
        return $this->hasMany(BillShare::class)->orderBy('id');
    }

    /**
     * The Bill and its Shares as one value, so one log row covers both.
     *
     * @return array<string, mixed>
     */
    public function activitySnapshot(): array
    {
        return [
            ...$this->baseActivitySnapshot(),
            'shares' => $this->shares()->get(['member_id', 'bps', 'amount'])->toArray(),
        ];
    }

    /**
     * Create and update are logged by SaveBill once the Shares exist.
     *
     * @return list<string>
     */
    protected function loggedActivity(): array
    {
        return ['deleted'];
    }

    /**
     * Bills dated within the calendar month "YYYY-MM".
     *
     * @param  Builder<Bill>  $query
     */
    #[Scope]
    protected function inMonth(Builder $query, string $month): void
    {
        $start = Carbon::createFromFormat('!Y-m', $month);

        $query->whereBetween('bill_date', [$start->toDateString(), $start->endOfMonth()->toDateString()]);
    }

    /**
     * The list/report row for this Bill; the payer relation must be loaded.
     *
     * @return array{id: int, title: string, category: string, amount: int, bill_date: string, payer: string}
     */
    public function toRow(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'category' => $this->category->value,
            'amount' => $this->amount,
            'bill_date' => $this->bill_date->toDateString(),
            'payer' => $this->payer->name,
        ];
    }

    protected function casts(): array
    {
        return [
            'category' => BillCategory::class,
            'split_mode' => SplitMode::class,
            'amount' => 'integer',
            'bill_date' => 'date:Y-m-d',
        ];
    }
}
