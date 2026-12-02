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

    public function test_non_admin_cannot_access_admin_api(): void
    {
        $viewer = User::where('email', 'demo@rengonitv.com')->firstOrFail();

        $this->actingAs($viewer)
            ->getJson('/api/admin/dashboard')
            ->assertStatus(403);
    }

    public function test_admin_can_crud_programs_and_settings(): void
    {
        $admin = User::where('email', 'admin@rengonitv.com')->firstOrFail();
        $categoryId = \App\Models\Category::firstOrFail()->id;

        $this->actingAs($admin)
            ->getJson('/api/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonStructure(['stats' => ['total_programs', 'users_count']]);

        $createRes = $this->actingAs($admin)
            ->postJson('/api/admin/programs', [
                'title' => 'Test Admin Show',
                'category_id' => $categoryId,
                'type' => 'show',
                'release_year' => 2026,
                'poster_url' => 'https://rengonitv.com/wp-content/uploads/2026/11/Bal_Krishna.jpg-1.jpeg',
                'synopsis' => 'Created from admin test.',
            ])
            ->assertStatus(201);

        $newId = $createRes->json('program.id');

        $this->actingAs($admin)
            ->postJson("/api/admin/programs/{$newId}/make-top")
            ->assertStatus(200)
            ->assertJsonPath('program.is_featured', true);

        $this->actingAs($admin)
            ->deleteJson("/api/admin/programs/{$newId}")
            ->assertStatus(200);

        $this->actingAs($admin)
            ->postJson('/api/admin/settings', ['rma_badge' => 'RMA 2026 TEST'])
            ->assertStatus(200)
            ->assertJsonPath('settings.rma_badge', 'RMA 2026 TEST');

        $this->actingAs($admin)
            ->postJson('/api/admin/settings', ['rma_pdf_url' => 'javascript:alert(1)'])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson('/api/admin/programs', [
                'title' => 'Bad URL Test',
                'category_id' => $categoryId,
                'type' => 'show',
                'release_year' => 2026,
                'poster_url' => 'javascript:alert(1)',
                'synopsis' => 'Should be rejected.',
            ])
            ->assertStatus(422);
    }
}
