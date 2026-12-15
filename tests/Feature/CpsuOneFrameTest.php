<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// CPSU ONE in-app tab (docs/CPSU-ONE-SSO-PREREQUISITE.md, Part A): only CPSU ONE may frame HRIS.
class CpsuOneFrameTest extends TestCase
{
    // JSON Accept: the base Controller then skips its notification-bell queries; the headers are the same.
    private array $json = ['Accept' => 'application/json'];

    protected function setUp(): void
    {
        parent::setUp();
        app('view')->getFinder()->setPaths([resource_path('views')]);
        config()->set('app.url', 'http://localhost');
        app('url')->forceRootUrl('http://localhost');
        config()->set('database.connections.mysql', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::purge('mysql');
        config()->set('database.default', 'mysql');

        // The login routes sit behind maintenance.login, which reads settings.maintenance.
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('maintenance')->default(false);
        });
        DB::table('settings')->insert(['maintenance' => false]);

        config(['services.cpsu_one.frame_ancestors' => 'https://one.cpsu.edu.ph']);
    }

    public function test_cpsu_one_may_frame_pages_and_no_other_site_may()
    {
        foreach (['getLogin', 'getLoginAdmin'] as $route) {
            $this->get(route($route), $this->json)
                ->assertOk()
                ->assertHeader('Content-Security-Policy', "frame-ancestors 'self' https://one.cpsu.edu.ph")
                ->assertHeaderMissing('X-Frame-Options');
        }
    }

    public function test_an_existing_policy_is_kept_and_frame_ancestors_appended()
    {
        Route::middleware('web')->get('/_csp-probe', fn () => response('ok')
            ->header('Content-Security-Policy', "default-src 'self';")
            ->header('X-Frame-Options', 'SAMEORIGIN'));

        $this->get('/_csp-probe', $this->json)
            ->assertHeader('Content-Security-Policy', "default-src 'self'; frame-ancestors 'self' https://one.cpsu.edu.ph")
            ->assertHeaderMissing('X-Frame-Options');
    }

    public function test_a_wildcard_is_never_allowed()
    {
        config(['services.cpsu_one.frame_ancestors' => '*  https://one.cpsu.edu.ph']);
        $this->get(route('getLogin'), $this->json)
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self' https://one.cpsu.edu.ph");

        config(['services.cpsu_one.frame_ancestors' => '*']);
        $this->get(route('getLogin'), $this->json)->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_nothing_changes_when_no_ancestors_are_set()
    {
        config(['services.cpsu_one.frame_ancestors' => null]);

        $this->get(route('getLogin'), $this->json)->assertOk()->assertHeaderMissing('Content-Security-Policy');
    }
}
