<?php

namespace App\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Writes an activity log row on every create, update and delete of the model, with the acting user.
 * A model that writes some of those rows itself (Bill, whose Shares are saved after the model event) lists the rest in `loggedActivity()`.
 *
 * @mixin Model
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        foreach (['created', 'updated', 'deleted'] as $action) {
            static::$action(function (self $model) use ($action): void {
                if (! in_array($action, $model->loggedActivity(), true)) {
                    return;
                }

                $model->logActivity(
                    $action,
                    $action === 'created' ? null : ($action === 'updated' ? $model->originalSnapshot() : $model->activitySnapshot()),
                    // A fresh read on create so columns filled by DB defaults are in the row.
                    $action === 'deleted' ? null : ($action === 'created' ? $model->fresh() : $model)->activitySnapshot(),
                );
            });
        }
    }

    /**
     * @param  array<array-key, mixed>|null  $before
     * @param  array<array-key, mixed>|null  $after
     */
    public function logActivity(string $action, ?array $before, ?array $after): void
    {
        ActivityLog::record(class_basename($this), $this->getKey(), $action, $before, $after);
    }

    /** @return array<string, mixed> */
    public function activitySnapshot(): array
    {
        return Arr::except($this->attributesToArray(), ['created_at', 'updated_at', 'deleted_at']);
    }

    /**
     * The model as it was before the unsaved change, for an update row.
     *
     * @return array<string, mixed>
     */
    private function originalSnapshot(): array
    {
        return $this->newInstance()->setRawAttributes($this->getRawOriginal())->activitySnapshot();
    }

    /** @return list<string> */
    protected function loggedActivity(): array
    {
        return ['created', 'updated', 'deleted'];
    }
}
