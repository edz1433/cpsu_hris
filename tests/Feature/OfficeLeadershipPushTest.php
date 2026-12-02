<?php

namespace Tests\Feature;

use App\Models\Office;
use App\Models\PushSubscription;
use App\Services\WebPush\OfficeLeadershipPush;
use App\Services\WebPush\PushSender;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// Push notices when an office gets a new head or OIC.
class OfficeLeadershipPushTest extends TestCase
{
    /** @var array<int, array{endpoints: array, message: array}> */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['mysql', 'payroll'] as $connection) {
            config()->set("database.connections.{$connection}", ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
            DB::purge($connection);
        }
        config()->set('webpush.public_key', 'test-public');
        config()->set('webpush.private_key', 'test-private');

        (require database_path('migrations/2026_11_17_000001_create_push_subscriptions_table.php'))->up();

        Schema::connection('mysql')->create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('emp_ID');
            $table->string('fname');
            $table->string('lname');
            $table->string('emp_dept')->nullable();
            $table->string('stat_1')->nullable();
            $table->timestamps();
        });
        Schema::connection('payroll')->create('offices', function (Blueprint $table) {
            $table->id();
            $table->string('office_name');
            $table->string('office_abbr')->nullable();
            $table->unsignedBigInteger('office_head_id')->nullable();
            $table->unsignedBigInteger('oic_id')->nullable();
            $table->string('group_by')->nullable();
            $table->timestamps();
        });

        DB::connection('mysql')->table('employees')->insert([
            ['id' => 1, 'emp_ID' => 'E-1', 'fname' => 'ANA', 'lname' => 'CRUZ', 'emp_dept' => '7', 'stat_1' => '1'],      // old head
            ['id' => 2, 'emp_ID' => 'E-2', 'fname' => 'BEN', 'lname' => 'REYES', 'emp_dept' => '7', 'stat_1' => '1'],     // new head
            ['id' => 3, 'emp_ID' => 'E-3', 'fname' => 'CARL', 'lname' => 'LIM', 'emp_dept' => '7', 'stat_1' => '1'],      // OIC
            ['id' => 4, 'emp_ID' => 'E-4', 'fname' => 'DIA', 'lname' => 'SY', 'emp_dept' => '7', 'stat_1' => '1'],        // staff
            ['id' => 5, 'emp_ID' => 'E-5', 'fname' => 'ED', 'lname' => 'GO', 'emp_dept' => '7', 'stat_1' => '0'],         // inactive staff
            ['id' => 6, 'emp_ID' => 'E-6', 'fname' => 'FAY', 'lname' => 'TAN', 'emp_dept' => '8', 'stat_1' => '1'],       // other office
        ]);
        DB::connection('payroll')->table('offices')->insert(['id' => 7, 'office_name' => 'Records Office', 'office_head_id' => 1]);

        foreach ([1, 2, 3, 4, 5, 6] as $id) {
            $endpoint = "https://push.example/employee-{$id}";
            PushSubscription::create([
                'subscriber_type' => 'employee', 'subscriber_id' => $id, 'endpoint' => $endpoint,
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

    private function update(array $values): array
    {
        $before = OfficeLeadershipPush::snapshot(7);
        DB::connection('payroll')->table('offices')->where('id', 7)->update($values);

        return OfficeLeadershipPush::messages(Office::find(7), $before, OfficeLeadershipPush::snapshot(7));
    }

    public function test_only_the_new_and_previous_head_are_told_of_a_new_head(): void
    {
        $messages = $this->update(['office_head_id' => 2]);

        $this->assertSame([2, 1], array_keys($messages)); // never the staff or another office
        $this->assertSame('You are now an office head', $messages[2]['title']);
        $this->assertStringContainsString('head of Records Office', $messages[2]['body']);
        $this->assertSame('Office head changed', $messages[1]['title']);
        $this->assertStringContainsString('no longer the head of Records Office. Ben Reyes takes over.', $messages[1]['body']);
        $this->assertSame('hris-office-7', $messages[1]['tag']);
    }

    public function test_an_oic_change_tells_only_the_oic_and_the_office_head(): void
    {
        $set = $this->update(['oic_id' => 3]);
        $this->assertSame([3, 1], array_keys($set));
        $this->assertSame('You are now the OIC', $set[3]['title']);
        $this->assertSame('OIC change in your office', $set[1]['title']);
        $this->assertSame('Carl Lim is now the Officer-in-Charge (OIC) of Records Office.', $set[1]['body']);

        $cleared = $this->update(['oic_id' => null]);
        $this->assertSame([3, 1], array_keys($cleared));
        $this->assertSame('OIC designation ended', $cleared[3]['title']);
        $this->assertSame('Records Office no longer has an OIC; Ana Cruz signs as head again.', $cleared[1]['body']);
    }

    public function test_saving_without_a_change_sends_nothing(): void
    {
        $this->assertSame([], $this->update(['office_name' => 'Records Office']));

        OfficeLeadershipPush::announce(7, OfficeLeadershipPush::snapshot(7));
        $this->app->terminate();
        $this->assertCount(0, $this->sent);
    }

    public function test_announce_pushes_after_the_response_to_each_persons_devices(): void
    {
        $before = OfficeLeadershipPush::snapshot(7);
        DB::connection('payroll')->table('offices')->where('id', 7)->update(['office_head_id' => 2]);

        OfficeLeadershipPush::announce(7, $before);
        $this->assertCount(0, $this->sent); // nothing until the response is sent
        $this->app->terminate();

        $byTitle = collect($this->sent)->mapWithKeys(fn ($s) => [$s['message']['title'] => $s['endpoints']]);
        $this->assertSame(['https://push.example/employee-2'], $byTitle['You are now an office head']);
        $this->assertSame(['https://push.example/employee-1'], $byTitle['Office head changed']);
        $this->assertCount(2, $this->sent);
        // Staff (3, 4), the inactive employee (5) and another office (6) get nothing.
        $reached = collect($this->sent)->pluck('endpoints')->flatten()->all();
        foreach ([3, 4, 5, 6] as $id) {
            $this->assertNotContains("https://push.example/employee-{$id}", $reached);
        }
    }

    public function test_a_new_office_tells_its_head(): void
    {
        DB::connection('payroll')->table('offices')->insert(['id' => 9, 'office_name' => 'Budget Office', 'office_head_id' => 6]);

        $messages = OfficeLeadershipPush::messages(Office::find(9), ['head' => null, 'oic' => null], OfficeLeadershipPush::snapshot(9));

        $this->assertSame('You are now an office head', $messages[6]['title']);
    }
}
