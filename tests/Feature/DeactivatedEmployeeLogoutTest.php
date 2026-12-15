<?php

namespace Tests\Feature;

use App\Http\Middleware\LogoutDeactivatedEmployees;
use App\Models\Employee;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// An employee whose account is deactivated (stat_1 no longer 1) is signed out on their next request,
// and open pages notice through the heartbeat (GET /maintenance-status).
class DeactivatedEmployeeLogoutTest extends TestCase
{
    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        app('view')->getFinder()->setPaths([resource_path('views')]);
        config()->set('app.url', 'http://localhost');
        app('url')->forceRootUrl('http://localhost');
        config()->set('database.connections.mysql', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::purge('mysql');
        config()->set('database.default', 'mysql');

        (require database_path('migrations/2026_10_08_000001_create_audit_logs_table.php'))->up();
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('maintenance')->default(false);
        });
        DB::table('settings')->insert(['maintenance' => false]);
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('emp_ID');
            $table->string('fname');
            $table->string('lname');
            $table->string('username')->nullable();
            $table->integer('stat_1')->default(1);
            $table->string('remember_token')->nullable();
            $table->timestamps();
        });
        $id = DB::table('employees')->insertGetId(['emp_ID' => 'E-1', 'fname' => 'JUAN', 'lname' => 'DELA CRUZ', 'stat_1' => 1]);
        $this->employee = Employee::find($id);
    }

    private function signIn(): void
    {
        $this->actingAs($this->employee, 'employee');
    }

    private function deactivate(): void
    {
        // Saved through the same object the guard holds. In a real request the guard loads the
        // employee from the database each time, so it sees the new stat_1 the same way.
        $this->employee->forceFill(['stat_1' => 2])->save();
    }

    public function test_an_active_employee_stays_signed_in()
    {
        $this->signIn();

        $this->get(route('maintenance.status'), ['X-Requested-With' => 'XMLHttpRequest'])->assertNoContent();
        $this->assertAuthenticatedAs($this->employee, 'employee');
    }

    public function test_the_heartbeat_signs_out_a_deactivated_employee_with_401()
    {
        $this->signIn();
        $this->deactivate();

        $this->get(route('maintenance.status'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(401)
            ->assertJson(['message' => LogoutDeactivatedEmployees::MESSAGE]);
        $this->assertGuest('employee');
    }

    public function test_a_page_request_redirects_a_deactivated_employee_to_the_login_page()
    {
        $this->signIn();
        $this->deactivate();

        $this->get(route('maintenance.status'))
            ->assertRedirect(route('getLogin'))
            ->assertSessionHas('error', LogoutDeactivatedEmployees::MESSAGE);
        $this->assertGuest('employee');
    }

    public function test_the_sign_out_is_recorded_in_the_audit_trail()
    {
        config()->set('audit.capture_in_console', true); // the audit trail skips console runs, like this test
        $this->signIn();
        $this->deactivate();

        $this->get(route('maintenance.status'), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(401);
        $this->assertTrue(DB::table('audit_logs')->where('action', 'logout')->exists());
    }
}
