<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * One create, update or delete of a Bill, Settlement, Member or the Split Rules, with before/after JSON.
 * Append-only: the app never updates or deletes a row.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $subject_type
 * @property int|null $subject_id
 * @property string $action
 * @property array<string, mixed>|null $before
 * @property array<string, mixed>|null $after
 * @property Carbon $created_at
 * @property-read User|null $user
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'activity_log';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Activity log rows are append-only.'));
        static::deleting(fn () => throw new LogicException('Activity log rows are append-only.'));
    }

    /**
     * @param  array<array-key, mixed>|null  $before
     * @param  array<array-key, mixed>|null  $after
     */
    public static function record(string $type, ?int $id, string $action, ?array $before, ?array $after): self
    {
        return static::create([
            'user_id' => Auth::id(),
            'subject_type' => $type,
            'subject_id' => $id,
            'action' => $action,
            'before' => $before,
            'after' => $after,
        ]);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array'];
    }
}
