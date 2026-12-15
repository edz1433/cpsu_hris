<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// CPSU ONE one-click sign-in (docs/CPSU-ONE-SSO-PREREQUISITE.md), adapted to HRIS:
// employees on the "employee" guard, matched by org_email, active when stat_1 = 1.
class CpsuOneSsoTest extends TestCase
{
    private string $secret = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        app('view')->getFinder()->setPaths([resource_path('views')]);
        config()->set('app.url', 'http://localhost');
        app('url')->forceRootUrl('http://localhost');
        foreach (['mysql', 'payroll'] as $connection) {
            config()->set("database.connections.$connection", ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
            DB::purge($connection);
        }
        config()->set('database.default', 'mysql');
        config(['services.cpsu_one.secret' => $this->secret, 'services.cpsu_one.frame_ancestors' => 'https://one.cpsu.edu.ph']);

        (require database_path('migrations/2026_10_08_000001_create_audit_logs_table.php'))->up();
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('maintenance')->default(false);
        });
        DB::table('settings')->insert(['maintenance' => false]);
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('fname')->nullable();
            $table->string('lname')->nullable();
            $table->string('username');
            $table->string('password')->nullable();
            $table->string('role')->nullable();
            $table->string('remember_token')->nullable();
            $table->timestamps();
        });
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('emp_ID');
            $table->string('fname');
            $table->string('lname');
            $table->string('username')->nullable();
            $table->string('org_email')->nullable();
            $table->string('password')->nullable();
            $table->integer('stat_1')->default(1);
            $table->string('remember_token')->nullable();
            $table->timestamps();
        });
    }

    private function employee(string $orgEmail, array $attributes = []): Employee
    {
        static $n = 0;
        $n++;
        $id = DB::table('employees')->insertGetId($attributes + [
            'emp_ID' => "E-$n", 'fname' => 'JUAN', 'lname' => 'DELA CRUZ',
            'username' => $orgEmail, 'org_email' => $orgEmail, 'stat_1' => 1,
        ]);

        return Employee::find($id);
    }

    private function link(string $email, ?int $time = null, ?string $secret = null): array
    {
        $time ??= now()->timestamp;

        return ['email' => $email, 'timestamp' => $time,
            'sso_token' => hash_hmac('sha256', strtolower($email).'|'.$time, $secret ?? $this->secret)];
    }

    public function test_a_signed_link_logs_the_employee_in_once()
    {
        $employee = $this->employee('juan@cpsu.edu.ph');
        $link = $this->link('Juan@cpsu.edu.ph');

        $this->get(route('cpsu-one-sso', $link))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($employee, 'employee');

        auth()->guard('employee')->logout();
        $this->get(route('cpsu-one-sso', $link))->assertRedirect(route('getLogin')); // replay refused
        $this->assertGuest('employee');
    }

    public function test_it_matches_org_email_not_username()
    {
        // HRIS usernames and org_email differ for some employees; CPSU ONE sends org_email.
        $employee = $this->employee('juan.delacruz@cpsu.edu.ph', ['username' => 'old.juan@cpsu.edu.ph']);

        $this->get(route('cpsu-one-sso', $this->link('juan.delacruz@cpsu.edu.ph')))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($employee, 'employee');
    }

    public function test_bad_expired_unknown_suspended_or_duplicate_links_are_refused()
    {
        $this->employee('juan@cpsu.edu.ph');
        $this->employee('suspended@cpsu.edu.ph', ['stat_1' => 2]);
        $this->employee('shared@cpsu.edu.ph');
        $this->employee('shared@cpsu.edu.ph');

        foreach ([
            $this->link('juan@cpsu.edu.ph', secret: str_repeat('x', 64)), // wrong secret
            $this->link('juan@cpsu.edu.ph', now()->timestamp - 300),     // expired
            $this->link('nobody@cpsu.edu.ph'),                            // not registered
            $this->link('suspended@cpsu.edu.ph'),                         // stat_1 = 2
            $this->link('shared@cpsu.edu.ph'),                            // two employees, ambiguous
        ] as $link) {
            $this->get(route('cpsu-one-sso', $link))
                ->assertRedirect(route('getLogin'))
                ->assertSessionHas('error');
            $this->assertGuest('employee');
        }
    }

    public function test_it_refuses_every_link_when_no_secret_is_configured()
    {
        $this->employee('juan@cpsu.edu.ph');
        config(['services.cpsu_one.secret' => null]);

        $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph')))->assertRedirect(route('getLogin'));
        $this->assertGuest('employee');
    }

    public function test_a_signed_in_hr_admin_is_switched_to_the_employee()
    {
        $admin = User::forceCreate(['username' => 'hrisadmin@cpsu.edu.ph', 'role' => 'Administrator']);
        $employee = $this->employee('juan@cpsu.edu.ph');
        $this->actingAs($admin, 'web');

        $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph')))->assertRedirect(route('dashboard'));
        $this->assertGuest('web');
        $this->assertAuthenticatedAs($employee, 'employee');
    }

    public function test_login_page_forwards_signed_links_and_cpsu_one_may_frame_pages()
    {
        $link = $this->link('juan@cpsu.edu.ph');
        // JSON Accept: the base Controller then skips its notification-bell queries; the headers are the same.
        $json = ['Accept' => 'application/json'];

        $this->get(route('getLogin', $link), $json)->assertRedirect(route('cpsu-one-sso', $link));
        $this->get(route('getLogin'), $json)->assertOk()
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self' https://one.cpsu.edu.ph");
    }

    public function test_no_frame_header_is_added_when_no_ancestors_are_set()
    {
        config(['services.cpsu_one.frame_ancestors' => null]);

        $this->get(route('getLogin'), ['Accept' => 'application/json'])->assertOk()->assertHeaderMissing('Content-Security-Policy');
    }
}
