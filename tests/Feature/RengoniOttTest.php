<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RengoniOttTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_spa_shell_loads(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Rengoni TV');
    }

    public function test_home_api_returns_catalog_sections(): void
    {
        $response = $this->getJson('/api/home');
        $response->assertStatus(200)
            ->assertJsonStructure([
                'featured',
                'trending',
                'new_releases',
                'shows',
                'movies',
                'music_and_shorts',
                'categories',
            ]);

        $this->assertNotEmpty($response->json('featured'));
        $this->assertNotEmpty($response->json('shows'));
    }

    public function test_programs_browse_endpoint_filters_by_type(): void
    {
        $response = $this->getJson('/api/programs?type=show');
        $response->assertStatus(200)
            ->assertJsonStructure(['programs', 'categories']);
        $this->assertNotEmpty($response->json('programs'));
    }

    public function test_program_detail_and_episodes_load(): void
    {
        $response = $this->getJson('/api/programs/beharbari-outpost');
        $response->assertStatus(200)
            ->assertJsonPath('program.slug', 'beharbari-outpost');

        $this->assertNotEmpty($response->json('program.youtube_playlist_url'));
    }

    public function test_authenticated_user_can_toggle_watchlist_and_save_progress(): void
    {
        $user = User::where('email', 'demo@rengonitv.com')->firstOrFail();
        $programId = \App\Models\Program::firstOrFail()->id;

        $this->actingAs($user)
            ->postJson('/api/watchlist/toggle', ['program_id' => $programId])
            ->assertStatus(200)
            ->assertJsonStructure(['in_watchlist', 'watchlist_ids']);

        $this->actingAs($user)
            ->postJson('/api/history/progress', [
                'program_id' => $programId,
                'progress_seconds' => 120,
                'duration_seconds' => 1440,
            ])
            ->assertStatus(200)
            ->assertJsonPath('history.progress_seconds', 120);
    }
}
