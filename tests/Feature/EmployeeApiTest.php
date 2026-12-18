<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// POST /api/v1/employees/...
class EmployeeApiTest extends TestCase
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

        Schema::connection('mysql')->create('employees', function (Blueprint $table) {
            $table->id();
            foreach (['fname', 'mname', 'lname', 'suffix', 'emp_dept', 'org_email', 'sex', 'password', 'tin', 'profile'] as $column) {
                $table->string($column)->nullable();
            }
            $table->integer('camp_id')->nullable();
            $table->integer('stat_1')->default(1);
        });
        Schema::connection('payroll')->create('offices', function (Blueprint $table) {
            $table->id();
            $table->string('office_name');
        });
        Schema::connection('payroll')->create('campuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
        });

        DB::connection('payroll')->table('offices')->insert(['id' => 7, 'office_name' => 'Registrar']);
        DB::connection('payroll')->table('campuses')->insert(['id' => 1, 'name' => 'CPSU Main']);
        DB::connection('mysql')->table('employees')->insert([
            ['id' => 5, 'fname' => 'ANA', 'mname' => 'LIM', 'lname' => 'CRUZ', 'suffix' => null, 'emp_dept' => '7', 'camp_id' => 1,
                'org_email' => 'ana@cpsu.edu.ph', 'sex' => 'Female', 'stat_1' => 1, 'password' => 'secret', 'tin' => '123'],
            ['id' => 6, 'fname' => 'BEN', 'mname' => null, 'lname' => 'REYES', 'suffix' => 'Jr.', 'emp_dept' => null, 'camp_id' => null,
                'org_email' => null, 'sex' => null, 'stat_1' => 2, 'password' => 'secret', 'tin' => '456'],
        ]);
    }

    public function test_it_requires_a_token(): void
    {
        $this->post('/api/v1/employees/list')->assertStatus(401);
        $this->post('/api/v1/employees/5')->assertStatus(401);

        // One token opens every v1 route: no per-route abilities.
        Sanctum::actingAs(new User);
        $this->post('/api/v1/employees/list')->assertOk();
    }

    public function test_it_lists_employees_with_only_the_agreed_fields(): void
    {
        Sanctum::actingAs(new User, ['employees:read']);

        $this->post('/api/v1/employees/list')->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('data', [
            ['id' => 5, 'fullname' => 'ANA LIM CRUZ', 'campus' => 'CPSU Main', 'office' => 'Registrar',
                'account_status' => 'Active', 'org_email' => 'ana@cpsu.edu.ph', 'gender' => 'Female', 'image' => null],
            ['id' => 6, 'fullname' => 'BEN REYES Jr.', 'campus' => null, 'office' => null,
                'account_status' => 'Suspended', 'org_email' => null, 'gender' => null, 'image' => null],
        ]);
        $this->post('/api/v1/employees/list', ['per_page' => 1, 'page' => 2])->assertOk()->assertJsonPath('data.0.id', 6);
        $this->post('/api/v1/employees/list', ['per_page' => 500])->assertStatus(422);
        $this->get('/api/v1/employees/list')->assertStatus(405);
    }

    public function test_it_checks_an_email_before_sign_in(): void
    {
        $this->post('/api/v1/employees/check-email', ['org_email' => 'ana@cpsu.edu.ph'])->assertStatus(401);

        Sanctum::actingAs(new User, ['employees:read']);
        $check = fn ($email) => $this->post('/api/v1/employees/check-email', ['org_email' => $email]);

        $check('ANA@cpsu.edu.ph')->assertOk()->assertJsonPath('allowed', true)->assertJsonPath('reason', null)->assertJsonPath('data.id', 5);
        $check('nobody@cpsu.edu.ph')->assertOk()->assertExactJson(['allowed' => false, 'reason' => 'not_found', 'data' => null]);

        DB::table('employees')->where('id', 6)->update(['org_email' => 'ben@cpsu.edu.ph']);
        $check('ben@cpsu.edu.ph')->assertExactJson(['allowed' => false, 'reason' => 'suspended', 'data' => null]);

        DB::table('employees')->where('id', 6)->update(['org_email' => 'ana@cpsu.edu.ph']);
        $check('ana@cpsu.edu.ph')->assertExactJson(['allowed' => false, 'reason' => 'duplicate_email', 'data' => null]);

        $check('')->assertStatus(422);
        $check('not-an-email')->assertStatus(422);
    }

    public function test_it_shows_one_employee(): void
    {
        Sanctum::actingAs(new User, ['employees:read']);

        $this->post('/api/v1/employees/5')->assertOk()->assertJsonPath('data.fullname', 'ANA LIM CRUZ');
        $this->post('/api/v1/employees/999')->assertStatus(404);
    }

    public function test_it_sends_the_profile_photo_as_base64(): void
    {
        Sanctum::actingAs(new User);
        $dir = public_path('Profile/Employee');
        is_dir($dir) || mkdir($dir, 0777, true);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        file_put_contents($dir . '/api-test-photo.png', $png);

        try {
            DB::table('employees')->where('id', 5)->update(['profile' => 'api-test-photo.png']);
            $this->post('/api/v1/employees/5')->assertJsonPath('data.image', 'data:image/png;base64,' . base64_encode($png));

            // Defaults, missing files and paths outside the folder give null.
            foreach (['default-female.png', 'missing.png', '../../.env'] as $profile) {
                DB::table('employees')->where('id', 5)->update(['profile' => $profile]);
                $this->post('/api/v1/employees/5')->assertJsonPath('data.image', null);
            }
        } finally {
            @unlink($dir . '/api-test-photo.png');
        }
    }
}
