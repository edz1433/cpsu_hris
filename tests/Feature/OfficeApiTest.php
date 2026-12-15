<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// POST /api/v1/offices/...
class OfficeApiTest extends TestCase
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
            foreach (['fname', 'mname', 'lname', 'suffix', 'position', 'password'] as $column) {
                $table->string($column)->nullable();
            }
        });
        Schema::connection('payroll')->create('offices', function (Blueprint $table) {
            $table->id();
            $table->string('office_name');
            $table->string('office_abbr')->nullable();
            $table->unsignedBigInteger('office_head_id')->nullable();
        });

        DB::connection('mysql')->table('employees')->insert([
            'id' => 5, 'fname' => 'ANA', 'mname' => null, 'lname' => 'CRUZ', 'suffix' => 'Jr.', 'position' => 'Registrar III', 'password' => 'secret',
        ]);
        DB::connection('payroll')->table('offices')->insert([
            ['id' => 7, 'office_name' => 'Registrar', 'office_head_id' => 5],
            ['id' => 8, 'office_name' => 'Archives', 'office_head_id' => null],
        ]);
    }

    public function test_it_requires_a_token_and_answers_in_json(): void
    {
        // No Accept header: must still be a JSON 401, not a redirect to the login page.
        $this->post('/api/v1/offices/list')->assertStatus(401)->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_any_v1_token_can_call_it(): void
    {
        // One token opens every v1 route: no per-route abilities.
        Sanctum::actingAs(new User);

        $this->post('/api/v1/offices/list')->assertOk();
    }

    public function test_it_lists_offices_with_head_and_designation(): void
    {
        Sanctum::actingAs(new User, ['offices:read']);

        $this->post('/api/v1/offices/list')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data', [
                ['id' => 8, 'name' => 'Archives', 'head' => null],
                ['id' => 7, 'name' => 'Registrar', 'head' => ['name' => 'ANA CRUZ Jr.', 'designation' => 'Registrar III']],
            ]);

        $this->post('/api/v1/offices/list', ['per_page' => 1, 'page' => 2])->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', 7);
        $this->post('/api/v1/offices/list', ['per_page' => 500])->assertStatus(422)->assertJsonValidationErrors('per_page');
    }

    public function test_it_shows_one_office(): void
    {
        Sanctum::actingAs(new User, ['offices:read']);

        $this->post('/api/v1/offices/7')->assertOk()->assertJsonPath('data.head.designation', 'Registrar III');
        $this->post('/api/v1/offices/999')->assertStatus(404)->assertHeader('Content-Type', 'application/json');
    }

    public function test_it_refuses_get(): void
    {
        Sanctum::actingAs(new User, ['offices:read']);

        $this->get('/api/v1/offices/list')->assertStatus(405);
        $this->get('/api/v1/offices/7')->assertStatus(405);
    }

    public function test_it_refuses_plain_http_when_the_site_is_https(): void
    {
        Sanctum::actingAs(new User, ['offices:read']);
        config()->set('app.url', 'https://hris.example');

        $this->post('/api/v1/offices/list')->assertStatus(403)->assertJson(['message' => 'HTTPS is required.']);
        $this->post('/api/v1/offices/list', [], ['X-Forwarded-Proto' => 'https'])->assertOk();
    }
}
