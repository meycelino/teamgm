<?php

namespace Tests\Feature;

use App\Models\Quote;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class QuoteManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithWorkspace(): User
    {
        $user = User::factory()->create();

        $workspace = Workspace::create([
            'owner_id' => $user->id,
            'name' => 'Workspace Quote',
            'slug' => 'workspace-quote',
        ]);

        WorkspaceMember::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        $user->update(['current_workspace_id' => $workspace->id]);

        return $user;
    }

    public function test_dashboard_shows_random_quote_and_only_active_quotes(): void
    {
        $user = $this->createUserWithWorkspace();

        Quote::create([
            'content' => 'Quote Alpha',
            'author' => 'Author A',
            'is_active' => true,
            'sort_order' => 0,
            'created_by' => $user->id,
        ]);

        Quote::create([
            'content' => 'Quote Beta',
            'author' => 'Author B',
            'is_active' => true,
            'sort_order' => 1,
            'created_by' => $user->id,
        ]);

        Quote::create([
            'content' => 'Quote Hidden',
            'author' => 'Author C',
            'is_active' => false,
            'sort_order' => 2,
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('activeQuotes', fn ($quotes) => collect($quotes)->count() === 2
                    && collect($quotes)->pluck('content')->sort()->values()->all() === ['Quote Alpha', 'Quote Beta'])
                ->where('currentQuoteIndex', fn (int $index) => $index >= 0 && $index <= 1)
            );
    }

    public function test_quote_manager_requires_permission(): void
    {
        Permission::findOrCreate('quote.manage');

        $user = $this->createUserWithWorkspace();

        $this->actingAs($user)
            ->get(route('quotes.index'))
            ->assertForbidden();

        $user->givePermissionTo('quote.manage');

        $this->actingAs($user)
            ->get(route('quotes.index'))
            ->assertOk();
    }

    public function test_authorized_user_can_create_update_and_delete_quote(): void
    {
        Permission::findOrCreate('quote.manage');

        $user = $this->createUserWithWorkspace();
        $user->givePermissionTo('quote.manage');

        $this->actingAs($user)
            ->post(route('quotes.store'), [
                'content' => 'Focus on the next correct step.',
                'author' => 'TeamGM',
                'is_active' => true,
                'sort_order' => 0,
            ])
            ->assertRedirect();

        $quote = Quote::where('content', 'Focus on the next correct step.')->firstOrFail();

        $this->actingAs($user)
            ->put(route('quotes.update', $quote), [
                'content' => 'Focus on the most important next step.',
                'author' => 'TeamGM Updated',
                'is_active' => false,
                'sort_order' => 3,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('quotes', [
            'id' => $quote->id,
            'content' => 'Focus on the most important next step.',
            'author' => 'TeamGM Updated',
            'is_active' => false,
            'sort_order' => 3,
        ]);

        $this->actingAs($user)
            ->delete(route('quotes.destroy', $quote))
            ->assertRedirect();

        $this->assertSoftDeleted('quotes', ['id' => $quote->id]);
    }
}
