<?php

namespace App\Models;

use App\Enums\ScheduleStatus;
use App\Models\Concerns\HasStatusHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Schedule extends Model
{
    use HasStatusHistory, SoftDeletes;

    protected $fillable = [
        'quotation_id',
        'schedule_number',
        'schedule_date',
        'start_date',
        'end_date',
        'reference_project',
        'prepared_by',
        'other_info',
        'scheduled_to',
        'client_company',
        'client_address',
        'client_phone',
        'attention',
        'contact_email',
        'status',
        'remarks',
        'status_modified_by',
        'status_modified_at',
        'created_by',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'schedule_date' => 'datetime',
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'status_modified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Schedule $schedule) {
            // Keep the linked quotation's status in step with the schedule.
            // Saved through Eloquent so the quotation's status history records the change.
            $quotation = $schedule->quotation;

            if (! $quotation) {
                return;
            }

            $status = ScheduleStatus::tryFrom(strtolower((string) $schedule->status)) ?? ScheduleStatus::Scheduled;
            $quotationStatus = $status->quotationStatus();

            if ($quotation->status !== $quotationStatus) {
                $quotation->status = $quotationStatus;
                $quotation->status_modified_at = now();
                $quotation->save();
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ScheduleItem::class);
    }

    public function personnel(): HasMany
    {
        return $this->hasMany(SchedulePersonnel::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ScheduleExpense::class);
    }
}
