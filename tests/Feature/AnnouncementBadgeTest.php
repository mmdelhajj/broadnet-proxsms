<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Database\Seeders\CoreDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementBadgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CoreDataSeeder::class);
    }

    public function test_unread_count_and_clear_on_view(): void
    {
        $customer = User::where('email', 'customer@senddesk.test')->first();
        Announcement::create(['title' => 'News 1', 'body' => 'hello', 'is_published' => true]);
        Announcement::create(['title' => 'News 2', 'body' => 'world', 'is_published' => true]);

        // Two unseen published announcements.
        $this->assertSame(2, $customer->fresh()->unreadAnnouncementCount());

        // Viewing the page clears the badge.
        $this->actingAs($customer)->get(route('announcements.index'))->assertOk();
        $this->assertSame(0, $customer->fresh()->unreadAnnouncementCount());

        // A new one published later counts again.
        $this->travel(1)->minutes();
        Announcement::create(['title' => 'News 3', 'body' => '!', 'is_published' => true]);
        $this->assertSame(1, $customer->fresh()->unreadAnnouncementCount());
        $this->travelBack();
    }

    public function test_badge_shows_in_topbar(): void
    {
        $customer = User::where('email', 'customer@senddesk.test')->first();
        Announcement::create(['title' => 'Heads up', 'body' => 'x', 'is_published' => true]);

        $this->actingAs($customer)->get('/dashboard')
            ->assertOk()
            ->assertSee('bi-bell-fill', false); // filled bell = there are unread
    }
}
