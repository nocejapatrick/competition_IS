<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContestantAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_drive_share_link_is_rewritten_to_a_direct_view_url(): void
    {
        $event = Event::factory()->create();
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.events.contestants.store', $event->id), [
            'name' => 'Contestant A',
            'number' => 1,
            'avatar_url' => 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOp/view?usp=sharing',
        ])->assertStatus(302);

        $this->assertDatabaseHas('contestants', [
            'name' => 'Contestant A',
            'avatar_url' => 'https://lh3.googleusercontent.com/d/1AbCdEfGhIjKlMnOp',
        ]);
    }

    public function test_google_drive_open_id_link_is_rewritten(): void
    {
        $event = Event::factory()->create();
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.events.contestants.store', $event->id), [
            'name' => 'Contestant B',
            'number' => 1,
            'avatar_url' => 'https://drive.google.com/open?id=1AbCdEfGhIjKlMnOp',
        ])->assertStatus(302);

        $this->assertDatabaseHas('contestants', [
            'name' => 'Contestant B',
            'avatar_url' => 'https://lh3.googleusercontent.com/d/1AbCdEfGhIjKlMnOp',
        ]);
    }

    public function test_non_drive_url_is_left_untouched(): void
    {
        $event = Event::factory()->create();
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.events.contestants.store', $event->id), [
            'name' => 'Contestant C',
            'number' => 1,
            'avatar_url' => 'https://example.com/photo.jpg',
        ])->assertStatus(302);

        $this->assertDatabaseHas('contestants', [
            'name' => 'Contestant C',
            'avatar_url' => 'https://example.com/photo.jpg',
        ]);
    }
}
