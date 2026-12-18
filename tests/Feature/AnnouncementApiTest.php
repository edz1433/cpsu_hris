<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// POST /api/v1/announcements/list
class AnnouncementApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('app.url', 'http://localhost');
        app('url')->forceRootUrl('http://localhost');
        foreach (['mysql', 'payroll'] as $connection) {
            config()->set("database.connections.{$connection}", ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
            DB::purge($connection);
        }
        config()->set('database.default', 'mysql');

        (require database_path('migrations/2026_12_02_000001_create_announcements_table.php'))->up();
        (require database_path('migrations/2026_12_18_000001_add_created_at_to_announcements_table.php'))->up();
        Schema::connection('payroll')->create('campuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
        });
        DB::connection('payroll')->table('campuses')->insert(['id' => 2, 'name' => 'CPSU Kabankalan']);
    }

    public function test_it_lists_only_active_announcements_with_created_at(): void
    {
        $this->post('/api/v1/announcements/list')->assertStatus(401);
        Sanctum::actingAs(new User);
        $this->travelTo('2026-12-18 10:00:00');

        $all = Announcement::create(['title' => 'DTR deadline', 'details' => 'for May', 'camp_id' => 0, 'start' => '2026-12-18 08:00', 'end' => '2026-12-20 17:00']);
        $campus = Announcement::create(['title' => 'Campus drill', 'camp_id' => 2, 'start' => '2026-12-17 08:00', 'end' => '2026-12-19 17:00']);
        Announcement::create(['title' => 'Hidden', 'status' => 0, 'start' => '2026-12-18 08:00', 'end' => '2026-12-20 17:00']);
        Announcement::create(['title' => 'Upcoming', 'start' => '2026-12-25 08:00', 'end' => '2026-12-25 17:00']);
        Announcement::create(['title' => 'Ended', 'start' => '2026-12-01 08:00', 'end' => '2026-12-02 17:00']);

        $this->post('/api/v1/announcements/list')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $campus->id)
            ->assertJsonPath('data.0.campus', 'CPSU Kabankalan')
            ->assertJsonPath('data.0.details', null)
            ->assertJsonPath('data.1.id', $all->id)
            ->assertJsonPath('data.1.campus', null)
            ->assertJsonPath('data.1.details', 'for May')
            ->assertJsonPath('data.1.created_at', now()->toIso8601String());

        // A campus gets its own plus the all-campus ones.
        $this->post('/api/v1/announcements/list', ['campus_id' => 5])->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $all->id);
        $this->post('/api/v1/announcements/list', ['campus_id' => 'x'])->assertStatus(422);
    }
}
