<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A single-use, expiring link that lets one Member become a User. Only the token's hash is stored.
 *
 * @property int $id
 * @property int $member_id
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $accepted_at
 * @property int|null $created_by_user_id
 */
#[Fillable(['member_id', 'token_hash', 'expires_at', 'created_by_user_id'])]
class Invitation extends Model
{
    public const VALID_DAYS = 7;

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Neither accepted nor expired. Revoking deletes the row, so a revoked Invitation never matches.
     *
     * @param  Builder<Invitation>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('accepted_at')->where('expires_at', '>', now());
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }
}
