<?php

namespace Tests\Feature;

use App\Models\Quotation;
use App\Models\Schedule;
use App\Services\ScheduleService;
use Tests\TestCase;

class ArchiveRestoreTest extends TestCase
{
    public function test_archiving_and_restoring_a_quotation_carries_its_schedule(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $quotation = $this->quotation($admin);
        $schedule = app(ScheduleService::class)->create([
            'quotation_id' => $quotation->id,
            'scheduled_to' => 'Test Client',
            'schedule_date' => now()->addDay(),
            'status' => 'scheduled',
        ]);

        $this->delete("/quotations/{$quotation->id}")->assertRedirect(route('quotations.index'));

        $this->assertSoftDeleted($quotation);
        $this->assertSoftDeleted($schedule);
        $this->get('/quotations/archives')->assertOk()->assertSee($quotation->quotation_number);

        $this->patch("/quotations/{$quotation->id}/restore")->assertRedirect(route('quotations.archives'));

        $this->assertNotSoftDeleted($quotation);
        $this->assertNotSoftDeleted($schedule);
        $this->assertNotNull(Schedule::find($schedule->id));
    }

    public function test_archiving_keeps_the_status_history(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $quotation = $this->quotation($admin);

        $quotation->delete();

        $this->assertSame(1, Quotation::withTrashed()->find($quotation->id)->statusHistories()->count());
    }

    public function test_staff_cannot_archive_someone_elses_quotation(): void
    {
        $owner = $this->staff();
        $quotation = $this->quotation($owner);

        $this->actingAs($this->staff())
            ->delete("/quotations/{$quotation->id}")
            ->assertForbidden();

        $this->assertNotSoftDeleted($quotation);
    }
}
