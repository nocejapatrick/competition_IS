<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\JudgeLock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventResultsTest extends TestCase
{
    use RefreshDatabase;

    private function eventWithRound(bool $locked): Event
    {
        $event = Event::factory()->create();
        $event->criteriaGroups()->create([
            'name' => 'Talent',
            'sequence' => 1,
            'weight' => 100,
            'calculation_method' => 'total_sum',
        ]);

        $contestant = $event->contestants()->create(['name' => 'Contestant A', 'number' => 1]);
        $judge = $event->judges()->create(['name' => 'Judge A', 'passkey' => '111111', 'status' => 'active']);

        if ($locked) {
            JudgeLock::create([
                'judge_id' => $judge->id,
                'contestant_id' => $contestant->id,
                'locked_at' => now(),
            ]);
        }

        return $event->fresh();
    }

    public function test_event_with_no_rounds_is_not_considered_locked(): void
    {
        $event = Event::factory()->create();

        $this->assertFalse($event->allRoundsLocked());
    }

    public function test_event_with_an_unlocked_round_is_not_considered_locked(): void
    {
        $event = $this->eventWithRound(locked: false);

        $this->assertFalse($event->allRoundsLocked());
    }

    public function test_event_with_every_round_locked_is_considered_locked(): void
    {
        $event = $this->eventWithRound(locked: true);

        $this->assertTrue($event->allRoundsLocked());
    }

    public function test_results_page_shows_interim_warning_when_not_fully_locked(): void
    {
        $event = $this->eventWithRound(locked: false);
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->get(route('admin.events.results', $event->id));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Events/Results')
            ->where('allRoundsLocked', false)
        );
    }

    public function test_results_page_reports_fully_locked_state(): void
    {
        $event = $this->eventWithRound(locked: true);
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->get(route('admin.events.results', $event->id));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Events/Results')
            ->where('allRoundsLocked', true)
        );
    }
}
