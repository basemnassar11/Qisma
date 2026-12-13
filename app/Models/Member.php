<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A person in the family who pays or owes; optionally linked to a User login.
 *
 * @property int $id
 * @property string $name
 * @property int|null $user_id
 * @property int $default_bps Default Split Rule in basis points (10000 = 100%).
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'user_id', 'default_bps', 'is_active'])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, LogsActivity;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Invitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /** @return HasOne<Invitation, $this> */
    public function pendingInvitation(): HasOne
    {
        return $this->hasOne(Invitation::class)->pending();
    }

    /** True once the Member has paid a Bill, owes a Share or sent/received a Settlement (soft-deleted ones count). */
    public function hasLedgerHistory(): bool
    {
        return Bill::withTrashed()->where('paid_by_member_id', $this->id)->exists()
            || BillShare::where('member_id', $this->id)->exists()
            || Settlement::withTrashed()->where(fn ($query) => $query
                ->where('from_member_id', $this->id)->orWhere('to_member_id', $this->id))->exists();
    }

    protected function casts(): array
    {
        return [
            'default_bps' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
