<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// Announcements: who can open the page, and add / edit / hide / delete.
class AnnouncementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('app.url', 'http://localhost');
        app('url')->forceRootUrl('http://localhost');
        foreach (['mysql', 'payroll'] as $connection) {
            config()->set("database.connections.$connection", ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
            DB::purge($connection);
        }
        config()->set('database.default', 'mysql');

        (require database_path('migrations/2026_10_08_000001_create_audit_logs_table.php'))->up();
        (require database_path('migrations/2026_12_02_000001_create_announcements_table.php'))->up();
        (require database_path('migrations/2026_12_18_000001_add_created_at_to_announcements_table.php'))->up();
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('maintenance')->default(false);
            $table->text('dtr_acct')->nullable();
        });
        DB::table('settings')->insert(['dtr_acct' => '']);
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('fname')->nullable();
            $table->string('lname')->nullable();
            $table->string('username');
            $table->string('password')->nullable();
            $table->string('role')->nullable();
            $table->string('access')->nullable();
            $table->string('remember_token')->nullable();
            $table->timestamps();
        });
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('emp_ID');
            $table->string('fname');
            $table->string('lname');
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->string('role')->default('employee');
            $table->integer('stat_1')->default(1);
            $table->integer('emp_status')->default(1);
            $table->integer('camp_id')->nullable();
            $table->string('remember_token')->nullable();
            $table->timestamps();
        });
        Schema::connection('payroll')->create('campuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
        });
        DB::connection('payroll')->table('campuses')->insert([['id' => 1, 'name' => 'Main Campus'], ['id' => 2, 'name' => 'Hinoba-an']]);

        // Access decisions and redirects only; AJAX skips the page-chrome queries.
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest']);
    }

    /** "access" flags with only the Announcements page (index 10) ticked, or nothing. */
    private function user(string $role, bool $granted): User
    {
        $flags = array_fill(0, count(User::PAGE_ACCESS), '0');
        $flags[User::PAGE_ACCESS['announcements'][0]] = $granted ? '1' : '0';

        return User::create(['username' => strtolower(str_replace(' ', '', $role)) . ($granted ? '1' : '0'), 'role' => $role, 'access' => implode(',', $flags)]);
    }

    private function valid(array $override = []): array
    {
        return $override + [
            'title' => 'DTR submission deadline (Regular Employees)',
            'details' => 'for May',
            'camp_id' => 0,
            'start' => '2026-12-09 08:00',
            'end' => '2026-12-09 17:00',
            'status' => 1,
            'show_date' => 1,
        ];
    }

    public function test_only_administrators_and_granted_hr_administrators_can_open_it(): void
    {
        $this->assertTrue($this->user('Administrator', false)->canAccessPage('announcements'));
        $this->assertTrue($this->user('HR Administrator', true)->canAccessPage('announcements'));
        $this->assertFalse($this->user('HR Administrator', false)->canAccessPage('announcements'));
        // Ticked by mistake for a role that may not have it: still refused.
        $this->assertFalse($this->user('Payroll Administrator', true)->canAccessPage('announcements'));
    }

    public function test_hr_administrators_saved_before_announcements_existed_can_open_it(): void
    {
        $legacy = fn (string $role) => User::create(['username' => 'legacy' . $role, 'role' => $role, 'access' => '1,1,1,1,1,1,1,1,0']);

        $this->assertTrue($legacy('HR Administrator')->canAccessPage('announcements'));
        $this->assertFalse($legacy('Payroll Administrator')->canAccessPage('announcements'));
    }

    public function test_accounts_without_access_are_turned_away(): void
    {
        $this->actingAs($this->user('HR Administrator', false), 'web')
            ->postJson(route('announcements.store'), $this->valid())->assertStatus(403);
        $this->actingAs($this->user('Payroll Administrator', true), 'web')
            ->postJson(route('announcements.store'), $this->valid())->assertStatus(403);
        $this->assertSame(0, Announcement::count());
    }

    public function test_employee_accounts_are_turned_away(): void
    {
        $employee = Employee::create(['emp_ID' => 'E-1', 'fname' => 'Ana', 'lname' => 'Reyes', 'username' => 'ana@example.test']);

        $this->actingAs($employee, 'employee')->post(route('announcements.store'), $this->valid())->assertRedirect();
        $this->assertSame(0, Announcement::count());
    }

    public function test_a_granted_hr_administrator_can_add_edit_hide_and_delete(): void
    {
        $this->actingAs($this->user('HR Administrator', true), 'web');

        $this->post(route('announcements.store'), $this->valid())->assertRedirect(route('announcements.index'));
        $item = Announcement::firstOrFail();
        $this->assertSame('DTR submission deadline (Regular Employees)', $item->title);
        $this->assertSame(1, $item->status);
        $this->assertTrue($item->show_date);
        $this->assertFalse($item->show_time); // unticked box
        $this->assertSame('Dec 9, 2026 · 8:00 AM – 5:00 PM', $item->scheduleLabel());

        $this->put(route('announcements.update', $item), $this->valid(['title' => 'IPCR deadline', 'camp_id' => 2, 'details' => '', 'show_time' => 1]))
            ->assertRedirect(route('announcements.index'));
        $item->refresh();
        $this->assertSame('IPCR deadline', $item->title);
        $this->assertSame(2, $item->camp_id);
        $this->assertSame('', $item->details);
        $this->assertTrue($item->show_time);

        $this->patch(route('announcements.toggle', $item));
        $this->assertSame(0, $item->refresh()->status);
        $this->assertSame('hidden', $item->state());
        $this->patch(route('announcements.toggle', $item));
        $this->assertSame(1, $item->refresh()->status);

        $this->delete(route('announcements.destroy', $item))->assertRedirect(route('announcements.index'));
        $this->assertSame(0, Announcement::count());
    }

    public function test_bad_input_is_refused(): void
    {
        $this->actingAs($this->user('Administrator', false), 'web');

        $this->postJson(route('announcements.store'), $this->valid(['end' => '2026-12-08 17:00']))->assertJsonValidationErrors('end');
        $this->postJson(route('announcements.store'), $this->valid(['title' => '']))->assertJsonValidationErrors('title');
        $this->postJson(route('announcements.store'), $this->valid(['camp_id' => 99]))->assertJsonValidationErrors('camp_id');
        $this->postJson(route('announcements.store'), $this->valid(['details' => str_repeat('x', 256)]))->assertJsonValidationErrors('details');
        $this->assertSame(0, Announcement::count());
    }

    /** Employees on campuses 1 and 2 (one inactive), each with a device, and a fake sender.
     *  (Test requests run the after-response step themselves, so the push has gone out when they return.) */
    private function devicesAndFakeSender(): void
    {
        (require database_path('migrations/2026_11_17_000001_create_push_subscriptions_table.php'))->up();
        config()->set('webpush.public_key', 'test-public');
        config()->set('webpush.private_key', 'test-private');
        config()->set('cache.default', 'array');

        foreach ([[1, 1, 1], [2, 1, 1], [3, 2, 1], [4, 2, 0]] as [$id, $camp, $active]) {
            DB::table('employees')->insert(['id' => $id, 'emp_ID' => "E-$id", 'fname' => 'A', 'lname' => 'B', 'camp_id' => $camp, 'stat_1' => $active]);
            $endpoint = "https://push.example/employee-$id";
            \App\Models\PushSubscription::create([
                'subscriber_type' => 'employee', 'subscriber_id' => $id, 'endpoint' => $endpoint,
                'endpoint_hash' => \App\Models\PushSubscription::hashEndpoint($endpoint), 'public_key' => 'p', 'auth_token' => 'a',
            ]);
        }

        $this->pushed = [];
        $pushed = &$this->pushed;
        $this->app->instance(\App\Services\WebPush\PushSender::class, new class($pushed) extends \App\Services\WebPush\PushSender {
            public function __construct(private array &$pushed)
            {
            }

            public function send(\Illuminate\Support\Collection $subscriptions, array $message): int
            {
                $this->pushed[] = ['endpoints' => $subscriptions->pluck('endpoint')->sort()->values()->all(), 'message' => $message];

                return $subscriptions->count();
            }
        });
    }

    private array $pushed = [];

    private function future(array $override = []): array
    {
        $day = now()->addDays(3)->format('Y-m-d');

        return $this->valid($override + ['start' => "$day 08:00", 'end' => "$day 17:00"]);
    }

    public function test_a_new_announcement_for_all_campuses_reaches_every_active_employee_once(): void
    {
        $this->devicesAndFakeSender();
        $this->actingAs($this->user('Administrator', false), 'web');

        $this->post(route('announcements.store'), $this->future(['show_time' => 1]))->assertSessionHas('success', 'Announcement added. Employees are being notified.');

        $this->assertCount(1, $this->pushed);
        $this->assertSame(['https://push.example/employee-1', 'https://push.example/employee-2', 'https://push.example/employee-3'], $this->pushed[0]['endpoints']);
        $message = $this->pushed[0]['message'];
        $this->assertSame('Announcement: DTR submission deadline (Regular Employees)', $message['title']);
        $this->assertSame(now()->addDays(3)->format('M j, Y') . ' · 8:00 AM – 5:00 PM — for May', $message['body']);

        // Editing it, or hiding and showing it again, does not send it again.
        $item = Announcement::firstOrFail();
        $this->put(route('announcements.update', $item), $this->future(['title' => 'Edited']));
        $this->patch(route('announcements.toggle', $item));
        $this->patch(route('announcements.toggle', $item));
        $this->assertCount(1, $this->pushed);
    }

    public function test_a_campus_announcement_reaches_only_that_campus(): void
    {
        $this->devicesAndFakeSender();
        $this->actingAs($this->user('Administrator', false), 'web');

        $this->post(route('announcements.store'), $this->future(['camp_id' => 2]));

        $this->assertSame(['https://push.example/employee-3'], $this->pushed[0]['endpoints']); // not campus 1, not the inactive one
    }

    public function test_hidden_or_ended_announcements_are_not_pushed_until_published(): void
    {
        $this->devicesAndFakeSender();
        $this->actingAs($this->user('Administrator', false), 'web');

        $this->post(route('announcements.store'), $this->future(['status' => 0]));
        $this->post(route('announcements.store'), $this->valid(['start' => '2020-01-01 08:00', 'end' => '2020-01-01 17:00']));
        $this->assertCount(0, $this->pushed);

        // Publishing the hidden one sends it.
        $this->patch(route('announcements.toggle', Announcement::where('status', 0)->first()));
        $this->assertCount(1, $this->pushed);
    }

    public function test_states_follow_the_dates(): void
    {
        $item = new Announcement(['start' => '2026-12-09 08:00', 'end' => '2026-12-11 17:00', 'status' => 1]);

        $this->assertSame('upcoming', $item->state(now()->setDate(2026, 12, 8)));
        $this->assertSame('ongoing', $item->state(now()->setDate(2026, 12, 10)));
        $this->assertSame('ended', $item->state(now()->setDate(2026, 12, 12)));
        $this->assertSame('Dec 9 – Dec 11, 2026', $item->scheduleLabel());
    }
}
