<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Score;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScoreResetTest extends TestCase
{
    use RefreshDatabase;

    private function eventWithScore(): array
    {
        $event = Event::factory()->create();
        $group = $event->criteriaGroups()->create([
            'name' => 'Talent',
            'sequence' => 1,
            'weight' => 100,
            'calculation_method' => 'total_sum',
        ]);
        $item = $group->criteriaItems()->create(['name' => 'Skill', 'max_points' => 10]);
        $contestant = $event->contestants()->create(['name' => 'Contestant A', 'number' => 1]);
        $judge = $event->judges()->create(['name' => 'Judge A', 'passkey' => '111111', 'status' => 'active']);

        Score::create([
            'judge_id' => $judge->id,
            'contestant_id' => $contestant->id,
            'criteria_item_id' => $item->id,
            'score_given' => 7.5,
        ]);

        return compact('event', 'group', 'item', 'contestant', 'judge');
    }

    public function test_judge_can_reset_their_own_unlocked_score(): void
    {
        ['event' => $event, 'item' => $item, 'contestant' => $contestant] = $this->eventWithScore();

        $this->post(route('judge.login', $event->id), ['passkey' => '111111']);

        $this->delete(route('judge.scores.destroy', [$event->id, $contestant->id, $item->id]))
            ->assertStatus(200);

        $this->assertDatabaseCount('scores', 0);
    }

    public function test_judge_cannot_reset_a_locked_score(): void
    {
        ['event' => $event, 'item' => $item, 'contestant' => $contestant] = $this->eventWithScore();

        $this->post(route('judge.login', $event->id), ['passkey' => '111111']);
        $this->post(route('judge.contestants.lock', [$event->id, $contestant->id]))->assertStatus(200);

        $this->delete(route('judge.scores.destroy', [$event->id, $contestant->id, $item->id]))
            ->assertStatus(423);

        $this->assertDatabaseCount('scores', 1);
    }
}
