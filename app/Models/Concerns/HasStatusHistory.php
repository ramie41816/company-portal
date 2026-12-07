<?php

namespace App\Models\Concerns;

use App\Models\StatusHistory;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Records every change of the model's `status` attribute in the status_histories table.
 * Changes are captured through model events, so they must go through Eloquent
 * ($model->save() / $model->update()), not query-builder updates.
 */
trait HasStatusHistory
{
    protected static function bootHasStatusHistory(): void
    {
        static::created(function ($model) {
            $model->recordStatusChange(null, $model->status);
        });

        static::updated(function ($model) {
            if ($model->wasChanged('status')) {
                $model->recordStatusChange($model->getRawOriginal('status'), $model->status);
            }
        });

        static::deleted(function ($model) {
            $isForceDelete = ! method_exists($model, 'isForceDeleting') || $model->isForceDeleting();

            if ($isForceDelete) {
                $model->statusHistories()->delete();
            }
        });
    }

    public function statusHistories(): MorphMany
    {
        return $this->morphMany(StatusHistory::class, 'statusable')->latest('id');
    }

    public function recordStatusChange(?string $from, ?string $to, ?string $note = null): void
    {
        if ($to === null || $to === '' || $from === $to) {
            return;
        }

        $this->statusHistories()->create([
            'from_status' => $from,
            'to_status' => $to,
            'changed_by' => auth()->id(),
            'note' => $note,
        ]);
    }
}
