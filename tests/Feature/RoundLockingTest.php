<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\JudgeLock;
use App\Models\Score;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoundLockingTest extends TestCase
{
    use RefreshDatabase;

    private function eventWithLockedContestant(): array
    {
        $event = Event::factory()->create();
        $group = $event->criteriaGroups()->create([
            'name' => 'Swimwear',
            'sequence' => 1,
            'weight' => 100,
            'calculation_method' => 'total_sum',
        ]);
        $item = $group->criteriaItems()->create(['name' => 'Poise', 'max_points' => 10]);
        $contestant = $event->contestants()->create(['name' => 'Contestant A', 'number' => 1]);
        $judge = $event->judges()->create(['name' => 'Judge A', 'passkey' => '111111', 'status' => 'active']);

        Score::create([
            'judge_id' => $judge->id,
            'contestant_id' => $contestant->id,
            'criteria_item_id' => $item->id,
            'score_given' => 9,
        ]);

        JudgeLock::create([
            'judge_id' => $judge->id,
            'contestant_id' => $contestant->id,
            'locked_at' => now(),
        ]);

        return compact('event', 'group', 'item', 'contestant', 'judge');
    }

    public function test_criteria_group_cannot_be_updated_once_judging_has_started(): void
    {
        ['event' => $event, 'group' => $group] = $this->eventWithLockedContestant();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.events.criteria-groups.update', [$event->id, $group->id]), [
                'weight' => 50,
            ])
            ->assertStatus(423);

        $this->assertEquals(100, $group->fresh()->weight);
    }

    public function test_criteria_group_cannot_be_deleted_once_judging_has_started(): void
    {
        ['event' => $event, 'group' => $group] = $this->eventWithLockedContestant();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.events.criteria-groups.destroy', [$event->id, $group->id]))
            ->assertStatus(423);

        $this->assertModelExists($group);
    }

    public function test_criteria_item_cannot_be_created_once_judging_has_started(): void
    {
        ['event' => $event, 'group' => $group] = $this->eventWithLockedContestant();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.events.criteria-groups.criteria-items.store', [$event->id, $group->id]), [
                'name' => 'New Criterion',
                'max_points' => 10,
            ])
            ->assertStatus(423);

        $this->assertEquals(1, $group->criteriaItems()->count());
    }

    public function test_criteria_item_cannot_be_updated_once_judging_has_started(): void
    {
        ['event' => $event, 'group' => $group, 'item' => $item] = $this->eventWithLockedContestant();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.events.criteria-groups.criteria-items.update', [$event->id, $group->id, $item->id]), [
                'max_points' => 20,
            ])
            ->assertStatus(423);

        $this->assertEquals(10, $item->fresh()->max_points);
    }

    public function test_criteria_item_cannot_be_deleted_once_judging_has_started(): void
    {
        ['event' => $event, 'group' => $group, 'item' => $item] = $this->eventWithLockedContestant();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.events.criteria-groups.criteria-items.destroy', [$event->id, $group->id, $item->id]))
            ->assertStatus(423);

        $this->assertModelExists($item);
    }

    public function test_criteria_structure_can_still_be_edited_before_judging_starts(): void
    {
        $event = Event::factory()->create();
        $group = $event->criteriaGroups()->create([
            'name' => 'Talent',
            'sequence' => 1,
            'weight' => 30,
            'calculation_method' => 'total_sum',
        ]);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.events.criteria-groups.update', [$event->id, $group->id]), [
                'weight' => 35,
            ])
            ->assertStatus(302);

        $this->assertEquals(35, $group->fresh()->weight);
    }

    public function test_event_finalizes_once_every_active_judge_locks_every_contestant_across_every_round_and_reopens_on_unlock(): void
    {
        $event = Event::factory()->create();
        $swimwear = $event->criteriaGroups()->create([
            'name' => 'Swimwear', 'sequence' => 1, 'weight' => 50, 'calculation_method' => 'total_sum',
        ]);
        $qanda = $event->criteriaGroups()->create([
            'name' => 'Q&A', 'sequence' => 2, 'weight' => 50, 'calculation_method' => 'total_sum',
        ]);
        $swimwearItem = $swimwear->criteriaItems()->create(['name' => 'Poise', 'max_points' => 10]);
        $qandaItem = $qanda->criteriaItems()->create(['name' => 'Answer Quality', 'max_points' => 10]);

        $contestant1 = $event->contestants()->create(['name' => 'Contestant A', 'number' => 1]);
        $contestant2 = $event->contestants()->create(['name' => 'Contestant B', 'number' => 2]);

        $judgeA = $event->judges()->create(['name' => 'Judge A', 'passkey' => '111111', 'status' => 'active']);
        $judgeB = $event->judges()->create(['name' => 'Judge B', 'passkey' => '222222', 'status' => 'active']);

        foreach ([$judgeA, $judgeB] as $judge) {
            foreach ([$contestant1, $contestant2] as $contestant) {
                foreach ([$swimwearItem, $qandaItem] as $item) {
                    Score::create([
                        'judge_id' => $judge->id,
                        'contestant_id' => $contestant->id,
                        'criteria_item_id' => $item->id,
                        'score_given' => 8,
                    ]);
                }
            }
        }

        $this->post(route('judge.login', $event->id), ['passkey' => '111111']);
        $this->post(route('judge.contestants.lock', [$event->id, $contestant1->id]))->assertStatus(200);

        $this->assertFalse($event->fresh()->allRoundsLocked(), 'Event should stay open until every judge locks every contestant.');

        $this->post(route('judge.contestants.lock', [$event->id, $contestant2->id]))->assertStatus(200);

        $this->assertFalse($event->fresh()->allRoundsLocked(), 'Event should stay open until the other judge locks too.');

        $this->flushSession();
        $this->post(route('judge.login', $event->id), ['passkey' => '222222']);
        $this->post(route('judge.contestants.lock', [$event->id, $contestant1->id]))->assertStatus(200);
        $this->post(route('judge.contestants.lock', [$event->id, $contestant2->id]))->assertStatus(200);

        $this->assertTrue($event->fresh()->allRoundsLocked(), 'Event should finalize once all active judges lock every contestant.');

        $admin = User::factory()->create();
        $this->actingAs($admin)
            ->delete(route('admin.events.judges.locks.unlock', [$event->id, $judgeA->id]))
            ->assertStatus(302);

        $this->assertFalse($event->fresh()->allRoundsLocked(), 'Unlocking one judge should reopen the event.');
        $this->assertEquals(
            0,
            JudgeLock::where('judge_id', $judgeA->id)->whereNotNull('locked_at')->count()
        );
    }

    public function test_judge_cannot_lock_a_contestant_with_incomplete_scores_across_every_round(): void
    {
        $event = Event::factory()->create();
        $swimwear = $event->criteriaGroups()->create([
            'name' => 'Swimwear', 'sequence' => 1, 'weight' => 50, 'calculation_method' => 'total_sum',
        ]);
        $qanda = $event->criteriaGroups()->create([
            'name' => 'Q&A', 'sequence' => 2, 'weight' => 50, 'calculation_method' => 'total_sum',
        ]);
        $swimwearItem = $swimwear->criteriaItems()->create(['name' => 'Poise', 'max_points' => 10]);
        $qanda->criteriaItems()->create(['name' => 'Answer Quality', 'max_points' => 10]);

        $contestant = $event->contestants()->create(['name' => 'Contestant A', 'number' => 1]);
        $judge = $event->judges()->create(['name' => 'Judge A', 'passkey' => '111111', 'status' => 'active']);

        // Only the Swimwear criterion is scored — Q&A is still missing.
        Score::create([
            'judge_id' => $judge->id,
            'contestant_id' => $contestant->id,
            'criteria_item_id' => $swimwearItem->id,
            'score_given' => 9,
        ]);

        $this->post(route('judge.login', $event->id), ['passkey' => '111111']);

        $this->post(route('judge.contestants.lock', [$event->id, $contestant->id]))
            ->assertStatus(422);

        $this->assertNull(
            JudgeLock::where('judge_id', $judge->id)->where('contestant_id', $contestant->id)->first()
        );
    }

    public function test_locking_one_contestant_does_not_lock_others(): void
    {
        $event = Event::factory()->create();
        $group = $event->criteriaGroups()->create([
            'name' => 'Talent',
            'sequence' => 1,
            'weight' => 100,
            'calculation_method' => 'total_sum',
        ]);
        $item = $group->criteriaItems()->create(['name' => 'Skill', 'max_points' => 10]);

        $contestant1 = $event->contestants()->create(['name' => 'Contestant A', 'number' => 1]);
        $contestant2 = $event->contestants()->create(['name' => 'Contestant B', 'number' => 2]);
        $judge = $event->judges()->create(['name' => 'Judge A', 'passkey' => '111111', 'status' => 'active']);

        foreach ([$contestant1, $contestant2] as $contestant) {
            Score::create([
                'judge_id' => $judge->id,
                'contestant_id' => $contestant->id,
                'criteria_item_id' => $item->id,
                'score_given' => 8,
            ]);
        }

        $this->post(route('judge.login', $event->id), ['passkey' => '111111']);
        $this->post(route('judge.contestants.lock', [$event->id, $contestant1->id]))->assertStatus(200);

        $this->assertNotNull(
            JudgeLock::where('judge_id', $judge->id)->where('contestant_id', $contestant1->id)->first()->locked_at
        );
        $this->assertNull(
            JudgeLock::where('judge_id', $judge->id)->where('contestant_id', $contestant2->id)->first()
        );
    }
}
