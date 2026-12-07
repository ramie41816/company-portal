<?php

namespace App\Services;

use App\Models\Quotation;
use App\Models\Schedule;
use App\Models\ScheduleExpense;
use App\Models\ScheduleItem;
use App\Models\SchedulePersonnel;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves a schedule together with its items, personnel and expenses.
 * Every write happens inside one transaction, so a failure never leaves a half-saved schedule.
 */
class ScheduleService
{
    private const LINE_KEYS = ['items', 'personnel', 'expenses'];

    public function create(array $validated): Schedule
    {
        return DB::transaction(function () use ($validated) {
            $quotationId = $validated['quotation_id'] ?? null;

            if ($quotationId) {
                // Lock the quotation row so two concurrent requests cannot both create a schedule for it
                Quotation::whereKey($quotationId)->lockForUpdate()->first();

                if (Schedule::where('quotation_id', $quotationId)->exists()) {
                    throw ValidationException::withMessages([
                        'quotation_id' => 'A schedule already exists for this quotation.',
                    ]);
                }
            }

            $data = Arr::except($validated, self::LINE_KEYS);
            $data['schedule_number'] = $this->generateScheduleNumber();
            $data['created_by'] = auth()->id();
            $data['status_modified_by'] = $this->currentUserLabel();
            $data['status_modified_at'] = now();

            $schedule = Schedule::create($data);

            $this->replaceLines($schedule, $validated);

            return $schedule;
        });
    }

    public function update(Schedule $schedule, array $validated): Schedule
    {
        return DB::transaction(function () use ($schedule, $validated) {
            $schedule->fill(Arr::except($validated, self::LINE_KEYS));

            if ($schedule->isDirty('status')) {
                $schedule->status_modified_by = $this->currentUserLabel();
                $schedule->status_modified_at = now();
            }

            $schedule->save();

            $schedule->items()->delete();
            $schedule->personnel()->delete();
            $schedule->expenses()->delete();

            $this->replaceLines($schedule, $validated);

            return $schedule;
        });
    }

    public function forceDelete(Schedule $schedule): void
    {
        DB::transaction(function () use ($schedule) {
            $schedule->items()->delete();
            $schedule->personnel()->delete();
            $schedule->expenses()->delete();
            $schedule->forceDelete();
        });
    }

    private function replaceLines(Schedule $schedule, array $validated): void
    {
        $lastMainItem = null;
        $grandTotal = 0.0;

        foreach ($validated['items'] ?? [] as $itemData) {
            $isSub = ! empty($itemData['is_sub']);
            $unitPrice = (float) $itemData['unit_price'];
            $quantity = (float) $itemData['quantity'];
            $total = round($unitPrice * $quantity, 2);
            $grandTotal += $total;

            $item = ScheduleItem::create([
                'schedule_id' => $schedule->id,
                'parent_id' => $isSub ? $lastMainItem?->id : null,
                'description' => $itemData['description'],
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'total' => $total,
            ]);

            if (! $isSub) {
                $lastMainItem = $item;
            }
        }

        $schedule->update(['total' => round($grandTotal, 2)]);

        foreach ($validated['personnel'] ?? [] as $personnelData) {
            SchedulePersonnel::create([
                'schedule_id' => $schedule->id,
                'name' => $personnelData['name'],
                'payment' => (float) $personnelData['payment'],
                'is_paid' => ! empty($personnelData['is_paid']),
                'role_in_schedule' => $personnelData['role_in_schedule'] ?? null,
                'notes' => $personnelData['notes'] ?? null,
            ]);
        }

        foreach ($validated['expenses'] ?? [] as $expenseData) {
            ScheduleExpense::create([
                'schedule_id' => $schedule->id,
                'expense_type' => $expenseData['expense_type'],
                'amount' => (float) $expenseData['amount'],
                'notes' => $expenseData['notes'] ?? null,
            ]);
        }
    }

    private function generateScheduleNumber(): string
    {
        do {
            $number = 'SCH-' . strtoupper(uniqid());
        } while (Schedule::withTrashed()->where('schedule_number', $number)->exists());

        return $number;
    }

    private function currentUserLabel(): string
    {
        $user = auth()->user();

        if (! $user) {
            return 'System';
        }

        $label = $user->userInfo?->initials ?: $user->name;

        return trim($label . ' (' . $user->id . ')');
    }
}
