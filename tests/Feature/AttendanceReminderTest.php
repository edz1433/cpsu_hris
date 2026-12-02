<?php

namespace Tests\Feature;

use App\Models\PushSubscription;
use App\Services\WebPush\AttendanceReminder;
use App\Services\WebPush\MaintenancePush;
use App\Services\WebPush\PushSender;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// Time-in / time-out reminders and maintenance announcements over web push.
class AttendanceReminderTest extends TestCase
{
    /** @var array<int, array{endpoints: array, message: array}> */
    private array $sent = [];

    // A Monday.
    private const DAY = '2026-11-30';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.mysql', [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]);
        DB::purge('mysql');
        config()->set('webpush.public_key', 'test-public');
        config()->set('webpush.private_key', 'test-private');

        (require database_path('migrations/2026_11_17_000001_create_push_subscriptions_table.php'))->up();

        $schema = Schema::connection('mysql');
        $schema->create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('emp_ID');
            $table->string('stat_1')->nullable();
            $table->timestamps();
        });
        $schema->create('official_times', function (Blueprint $table) {
            $table->id();
            $table->string('empid');
            foreach (['mon', 'tue', 'wed', 'thu', 'fri'] as $day) {
                $table->string("morn_{$day}")->nullable();
                $table->string("aft_{$day}")->nullable();
            }
            $table->timestamps();
        });
        $schema->create('dtrs', function (Blueprint $table) {
            $table->id();
            $table->string('emp_ID');
            $table->date('date');
            $table->string('time_in')->nullable();
            $table->string('time_out')->nullable();
        });
        $schema->create('leave_applications', function (Blueprint $table) {
            $table->id();
            $table->string('empid');
            $table->integer('leave_type');
            $table->string('date_range')->nullable();
            $table->integer('status')->default(1);
            $table->integer('remarks_stat')->default(0);
            $table->timestamps();
        });
        $schema->create('leave_cto_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('leave_application_id');
            $table->date('cto_date');
            $table->decimal('hours', 5, 2)->default(8);
            $table->timestamps();
        });

        $db = DB::connection('mysql');
        $db->table('employees')->insert([
            ['id' => 10, 'emp_ID' => 'E-10', 'stat_1' => '1'],
            ['id' => 11, 'emp_ID' => 'E-11', 'stat_1' => '0'], // inactive
        ]);
        $db->table('official_times')->insert([
            'empid' => 'E-10',
            'morn_mon' => '08:00:00-12:00:00', 'aft_mon' => '13:00:00-17:00:00',
        ]);

        foreach ([['employee', 10], ['employee', 11], ['user', 1]] as [$type, $id]) {
            $endpoint = "https://push.example/{$type}-{$id}";
            PushSubscription::create([
                'subscriber_type' => $type, 'subscriber_id' => $id, 'endpoint' => $endpoint,
                'endpoint_hash' => PushSubscription::hashEndpoint($endpoint), 'public_key' => 'p', 'auth_token' => 'a',
            ]);
        }

        $sent = &$this->sent;
        $this->app->instance(PushSender::class, new class($sent) extends PushSender {
            public function __construct(private array &$sent)
            {
            }

            public function send(Collection $subscriptions, array $message): int
            {
                $this->sent[] = ['endpoints' => $subscriptions->pluck('endpoint')->sort()->values()->all(), 'message' => $message];

                return $subscriptions->count();
            }
        });
    }

    private function runAt(string $time, string $date = self::DAY): int
    {
        return app(AttendanceReminder::class)->run(Carbon::parse("{$date} {$time}"));
    }

    private function dtr(string $timeIn = null, string $timeOut = null): void
    {
        DB::connection('mysql')->table('dtrs')->insert([
            'emp_ID' => 'E-10', 'date' => self::DAY, 'time_in' => $timeIn, 'time_out' => $timeOut,
        ]);
    }

    public function test_time_in_reminder_goes_out_five_minutes_before_the_schedule_once(): void
    {
        $this->assertSame(0, $this->runAt('07:54'));
        $this->assertSame(1, $this->runAt('07:55'));
        $this->assertSame(0, $this->runAt('07:56'));

        $this->assertCount(1, $this->sent);
        $this->assertSame(['https://push.example/employee-10'], $this->sent[0]['endpoints']);
        $this->assertSame('Time to time in', $this->sent[0]['message']['title']);
        $this->assertStringContainsString('starts at 8:00 AM', $this->sent[0]['message']['body']);
        $this->assertSame('hris-attendance', $this->sent[0]['message']['tag']);
    }

    public function test_each_of_the_four_punches_gets_a_reminder(): void
    {
        foreach (['07:55', '12:01', '12:55', '17:00'] as $time) {
            $this->assertSame(1, $this->runAt($time), "at {$time}");
        }

        $bodies = array_map(fn ($s) => $s['message']['body'], $this->sent);
        $this->assertStringContainsString('morning schedule starts at 8:00 AM', $bodies[0]);
        $this->assertStringContainsString('morning schedule ended at 12:00 PM', $bodies[1]);
        $this->assertStringContainsString('afternoon schedule starts at 1:00 PM', $bodies[2]);
        $this->assertStringContainsString('afternoon schedule ends at 5:00 PM', $bodies[3]);
    }

    public function test_a_missed_tick_is_caught_up_within_the_grace_window(): void
    {
        $this->assertSame(1, $this->runAt('07:57'));
        $this->assertSame(0, $this->runAt('07:58'));
    }

    public function test_no_reminder_for_a_punch_already_made(): void
    {
        $this->dtr('07:40:00', '11:59:00');

        $this->assertSame(0, $this->runAt('07:55'));
        $this->assertSame(0, $this->runAt('12:01'));
        $this->assertSame(1, $this->runAt('12:55'));
    }

    public function test_noon_time_out_reminder_comes_one_minute_after_the_morning_ends(): void
    {
        $this->assertSame(0, $this->runAt('12:00'));
        $this->assertSame(1, $this->runAt('12:01'));
        $this->assertSame('Time to time out', $this->sent[0]['message']['title']);
    }

    public function test_a_time_out_made_right_at_noon_skips_the_noon_reminder(): void
    {
        $this->dtr('07:50:00', '12:00:00');

        $this->assertSame(0, $this->runAt('12:01'));
    }

    public function test_explain_reports_the_day_without_sending(): void
    {
        $this->dtr('07:50:00', null);

        $lines = implode("\n", app(AttendanceReminder::class)->explain(Carbon::parse(self::DAY . ' 12:01')));

        $this->assertStringContainsString('Schedule: 08:00-12:00, 13:00-17:00', $lines);
        $this->assertMatchesRegularExpression('/07:55\s+morning in:\s+skipped: already punched/', $lines);
        $this->assertMatchesRegularExpression('/12:01\s+noon out:\s+due now/', $lines);
        $this->assertMatchesRegularExpression('/12:55\s+afternoon in:\s+upcoming/', $lines);
        $this->assertStringContainsString('Scheduler last ran the reminders: never', $lines);
        $this->assertCount(0, $this->sent);
    }

    public function test_no_reminder_on_an_approved_leave_day(): void
    {
        DB::connection('mysql')->table('leave_applications')->insert([
            'empid' => 'E-10', 'leave_type' => 1, 'date_range' => '2026-11-27 to 2026-12-01', 'status' => 4, 'remarks_stat' => 0,
        ]);

        $this->assertSame(0, $this->runAt('07:55'));
    }

    public function test_disapproved_or_unfinished_leave_does_not_stop_reminders(): void
    {
        DB::connection('mysql')->table('leave_applications')->insert([
            ['empid' => 'E-10', 'leave_type' => 1, 'date_range' => self::DAY, 'status' => 4, 'remarks_stat' => 4], // canceled
            ['empid' => 'E-10', 'leave_type' => 1, 'date_range' => self::DAY, 'status' => 2, 'remarks_stat' => 0], // pending
        ]);

        $this->assertSame(1, $this->runAt('07:55'));
    }

    public function test_no_reminder_on_an_approved_cto_day(): void
    {
        $db = DB::connection('mysql');
        $id = $db->table('leave_applications')->insertGetId([
            'empid' => 'E-10', 'leave_type' => 16, 'status' => 4, 'remarks_stat' => 0,
        ]);
        $db->table('leave_cto_dates')->insert(['leave_application_id' => $id, 'cto_date' => self::DAY]);

        $this->assertSame(0, $this->runAt('07:55'));
    }

    public function test_no_reminder_on_a_rest_day(): void
    {
        $this->assertSame(0, $this->runAt('07:55', '2026-11-28')); // Saturday
    }

    public function test_nothing_is_sent_while_push_is_not_configured(): void
    {
        config()->set('webpush.private_key', null);

        $this->assertSame(0, $this->runAt('07:55'));
        $this->assertSame([], $this->sent);
    }

    public function test_maintenance_on_and_off_reach_every_device(): void
    {
        MaintenancePush::announce(true);
        MaintenancePush::announce(false);
        $this->app->terminate();

        $this->assertCount(2, $this->sent);
        $every = ['https://push.example/employee-10', 'https://push.example/employee-11', 'https://push.example/user-1'];
        $this->assertSame($every, $this->sent[0]['endpoints']);
        $this->assertSame('HRIS is under maintenance', $this->sent[0]['message']['title']);
        $this->assertSame('HRIS is back online', $this->sent[1]['message']['title']);
        $this->assertSame('hris-maintenance', $this->sent[1]['message']['tag']);
    }
}
