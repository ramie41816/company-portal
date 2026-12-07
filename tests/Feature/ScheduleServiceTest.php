<?php

namespace Tests\Feature;

use App\Models\Schedule;
use App\Models\StatusHistory;
use App\Services\ScheduleService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ScheduleServiceTest extends TestCase
{
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'scheduled_to' => 'Test Client',
            'schedule_date' => now()->addDay(),
            'status' => 'scheduled',
            'items' => [
                ['description' => 'Aircon cleaning', 'quantity' => 2, 'unit_price' => 1500],
                ['description' => 'Filter replacement', 'quantity' => 2, 'unit_price' => 300, 'is_sub' => '1'],
                ['description' => 'Freon top-up', 'quantity' => 1, 'unit_price' => 1200],
            ],
            'personnel' => [['name' => 'Ben', 'payment' => 1500, 'role_in_schedule' => 'Lead Technician']],
            'expenses' => [['expense_type' => 'Fuel', 'amount' => 500]],
        ];
    }

    public function test_it_saves_items_with_sub_items_and_the_grand_total(): void
    {
        $this->actingAs($this->admin());

        $schedule = app(ScheduleService::class)->create($this->payload());

        $this->assertSame(3000 + 600 + 1200, (int) $schedule->fresh()->total);
        $this->assertCount(3, $schedule->items);
        $this->assertCount(1, $schedule->personnel);
        $this->assertCount(1, $schedule->expenses);

        [$main, $sub, $second] = $schedule->items()->orderBy('id')->get()->all();
        $this->assertNull($main->parent_id);
        $this->assertSame($main->id, $sub->parent_id);
        $this->assertNull($second->parent_id);
    }

    public function test_scheduling_a_quotation_moves_it_through_its_statuses(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $quotation = $this->quotation($admin);

        $schedule = app(ScheduleService::class)->create($this->payload(['quotation_id' => $quotation->id]));
        $this->assertSame('ongoing', $quotation->fresh()->status);

        app(ScheduleService::class)->update($schedule, $this->payload(['quotation_id' => $quotation->id, 'status' => 'completed']));
        $this->assertSame('completed', $quotation->fresh()->status);
    }

    public function test_a_quotation_cannot_get_a_second_schedule(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $quotation = $this->quotation($admin);

        app(ScheduleService::class)->create($this->payload(['quotation_id' => $quotation->id]));

        $this->expectException(ValidationException::class);
        app(ScheduleService::class)->create($this->payload(['quotation_id' => $quotation->id]));
    }

    public function test_status_changes_are_recorded_with_who_made_them(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $schedule = app(ScheduleService::class)->create($this->payload());
        app(ScheduleService::class)->update($schedule, $this->payload(['status' => 'ongoing']));

        $history = $schedule->statusHistories()->get();

        $this->assertCount(2, $history);
        $this->assertSame([null, 'scheduled'], [$history[1]->from_status, $history[1]->to_status]);
        $this->assertSame(['scheduled', 'ongoing'], [$history[0]->from_status, $history[0]->to_status]);
        $this->assertSame($admin->id, $history[0]->changed_by);
    }

    public function test_force_deleting_removes_lines_and_history(): void
    {
        $this->actingAs($this->admin());

        $schedule = app(ScheduleService::class)->create($this->payload());
        app(ScheduleService::class)->forceDelete($schedule);

        $this->assertNull(Schedule::withTrashed()->find($schedule->id));
        $this->assertSame(0, StatusHistory::where('statusable_type', Schedule::class)->count());
    }
}
