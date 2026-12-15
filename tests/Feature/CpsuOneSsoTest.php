<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// CPSU ONE one-click sign-in (docs/CPSU-ONE-SSO-PREREQUISITE.md, Part B), adapted to HRIS:
// employees on the "employee" guard, matched by org_email, active when stat_1 = 1.
class CpsuOneSsoTest extends TestCase
{
    // TEST-ONLY key pair from the kit, never used anywhere else. The real public key is fetched from CPSU ONE.
    private const PRIVATE_KEY = <<<'PEM'
-----BEGIN PRIVATE KEY-----
MIIEvQIBADANBgkqhkiG9w0BAQEFAASCBKcwggSjAgEAAoIBAQDMDhrQN/zPPRXT
G4ivf5EJY1q74dctXjGL2BmWbePkDNdETQhc2sPgUaxlp9VXf3Q8Tr1kRp9D0nmP
fSCQvofl8njo0LkertUGH0Q9K+M62nDbQt8djvTuy/ywlLidZdbr7/i2rdxkqJre
h/gUV0Udvb6zrLL0uolKAudcnVNRFrIHxCT6KFqUsPsv/KzK/KP6znc2ayiGEKGg
jvvn243UvgV8Pv5/6ScgC+f4Rz+jUCq7eyREiXN4XZHGZ6x38THnW+2G0CIBorpu
JbjCTV9hTveb6HMvGZhofkGG5tQ8aoj06GHCN/3b0C/6t6HgKN0b5/iTLyzAfJDp
8ml/veAhAgMBAAECggEAD/hHoBr4THDTroYLDG8lAabWtk8ZGSoezGV2hTJ8VtVW
xffrFbdNBAHoW+axeKEB5BQRLadQS3gjaY00WVesCPKmhKlh35VKbemlsc2SQawl
unyb5nM710eRiHFZ7H7zUzD2AQ1k1bTotU36EVTOKjh208GKRO3SFP/arcHQquRs
6uEdXBO/20z7T9WYUfAprFlnGXV8nrcxVotvFXCTwAyT9hRwKEwVaXmfOXkMxJFN
w9qAjX2WLOykhgfl1zjEuxoyf29qNYbZl4vOjdCaKxATnie/OfjqJAhQm7Fe1VS7
DpdmI88TP1zrvKiVZZ9ETzSwoAtWhT5JmvZsh8YyFQKBgQD+1ntHPiRwgyOTnGcI
RSCR/m6aEhD5kDftTZNJzDAeHrqC+jQmeQhuM/kGdakLzh/DmyMNAYNS1ddYcSoM
xQ3OVMaeRRlfe4IrU4d5/sCbio/KxxXUu+0IJ5efyvjUMCrrocnu2cAZVM4NYfOn
GMKfETZRa/oPjYFm3TJbBM5mTQKBgQDM/FXV2fCo/ncTegBSGLzIXrigJyfObge3
4pgOyIerY/WkaBfqyTZxci8jMGAK2X+picTKS2gA/Y4kRR58SOiGHRUxwr9oe4Bc
vX0JXXGsF/PCoyakeEyyWH6eG1hF2OcuY4NMz6SuZbeiFmF+Q7drHgnxN+eaPWsD
2uVB8QbzJQKBgQCQiq7ZtdGNT5R6QRffhPX4WMv674xZQQe3vWxxSzNvohY//BJg
T/4MI8Z3d30uiPdTR0cWNWl7Lnc6XtVu8MXn5gXR93dwxOkMEhChjXFJx8nPRiSH
yR+kpHBH3iRMlhWCGP4kT7W5qHRG+uvsNwsMlgKtJAVtlOF0qrnJDmzTcQKBgCBw
MhkkYvwrQKa5YMGdHorKyoa1i4wUR25nEk8MlsOdjurUeixyaQYs3p6/8gLlhllK
7vRgWHYHqe29bmSWmQ1YHtmACxA6swZ6CgZoXiuwoqeDcAMI8oIqlObqRt7Ow07I
+qc2GMZsXFHvHsB/cNAnscUVZrY2z++NPUhhHwttAoGAKP24/1EHB4i1mhkXs2+H
r7KQe3FP9touOFMl0EWPtCwU3HYkwMM+q5SHrHOVdUmsdtwdNdCDs8TRJzn+IkYZ
DzmoO3D66hbL3z0rGCYbiwts8JJPhiCidZFbeGzoozJethG1GfdNhx0i6kxstaE6
cO7mTkOx6Hos2HJ8Y2NS5Ew=
-----END PRIVATE KEY-----
PEM;

    private const PUBLIC_KEY = <<<'PEM'
-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAzA4a0Df8zz0V0xuIr3+R
CWNau+HXLV4xi9gZlm3j5AzXRE0IXNrD4FGsZafVV390PE69ZEafQ9J5j30gkL6H
5fJ46NC5Hq7VBh9EPSvjOtpw20LfHY707sv8sJS4nWXW6+/4tq3cZKia3of4FFdF
Hb2+s6yy9LqJSgLnXJ1TURayB8Qk+ihalLD7L/ysyvyj+s53NmsohhChoI7759uN
1L4FfD7+f+knIAvn+Ec/o1Aqu3skRIlzeF2Rxmesd/Ex51vthtAiAaK6biW4wk1f
YU73m+hzLxmYaH5BhubUPGqI9Ohhwjf929Av+reh4CjdG+f4ky8swHyQ6fJpf73g
IQIDAQAB
-----END PUBLIC KEY-----
PEM;

    // JSON Accept: the base Controller then skips its notification-bell queries; the headers are the same.
    private array $json = ['Accept' => 'application/json'];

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
        config([
            'services.cpsu_one.url' => 'https://one.cpsu.edu.ph',
            'services.cpsu_one.code' => 'HRIS',
            'services.cpsu_one.public_key' => base64_encode(self::PUBLIC_KEY), // override; the fetch tests clear it
            'services.cpsu_one.frame_ancestors' => 'https://one.cpsu.edu.ph',
        ]);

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

    /** A link exactly as CPSU ONE builds it. */
    private function link(string $email, ?int $time = null, string $aud = 'HRIS'): array
    {
        $time ??= now()->timestamp;
        openssl_sign(strtolower($email).'|'.$time.'|'.$aud, $signature, self::PRIVATE_KEY, OPENSSL_ALGO_SHA256);

        return ['email' => $email, 'timestamp' => $time, 'aud' => $aud,
            'cpsu_sig' => rtrim(strtr(base64_encode($signature), '+/', '-_'), '=')];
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

    public function test_tampered_expired_other_system_unknown_suspended_or_duplicate_links_are_refused()
    {
        $this->employee('juan@cpsu.edu.ph');
        $this->employee('suspended@cpsu.edu.ph', ['stat_1' => 2]);
        $this->employee('shared@cpsu.edu.ph');
        $this->employee('shared@cpsu.edu.ph');
        $this->employee('pedro@cpsu.edu.ph');

        $tampered = $this->link('juan@cpsu.edu.ph');
        $tampered['email'] = 'pedro@cpsu.edu.ph';

        foreach ([
            $tampered,                                                 // email changed after signing
            $this->link('juan@cpsu.edu.ph', now()->timestamp - 300),  // expired
            $this->link('juan@cpsu.edu.ph', aud: 'CISS'),             // made for another system
            $this->link('nobody@cpsu.edu.ph'),                         // not registered here
            $this->link('suspended@cpsu.edu.ph'),                      // stat_1 = 2
            $this->link('shared@cpsu.edu.ph'),                         // two employees, ambiguous
        ] as $link) {
            $this->get(route('cpsu-one-sso', $link))->assertRedirect(route('getLogin'))->assertSessionHas('error');
            $this->assertGuest('employee');
        }
    }

    public function test_a_refusal_logs_its_reason_but_never_the_link_or_email()
    {
        $this->employee('suspended@cpsu.edu.ph', ['stat_1' => 2]);
        $logged = [];
        \Illuminate\Support\Facades\Log::listen(function ($message) use (&$logged) {
            if ($message->message === 'cpsu-one-sso.rejected') {
                $logged[] = $message->context;
            }
        });

        foreach ([
            'other_system' => $this->link('juan@cpsu.edu.ph', aud: 'CISS'),
            'expired' => $this->link('juan@cpsu.edu.ph', now()->timestamp - 300),
            'no_employee' => $this->link('nobody@cpsu.edu.ph'),
            'not_active' => $this->link('suspended@cpsu.edu.ph'),
        ] as $reason => $link) {
            $this->get(route('cpsu-one-sso', $link))->assertRedirect(route('getLogin'));
            $last = end($logged);
            $this->assertSame($reason, $last['reason']);
            $this->assertStringNotContainsString('@', json_encode($last));
            $this->assertStringNotContainsString($link['cpsu_sig'], json_encode($last));
        }
    }

    public function test_the_public_key_setting_accepts_the_formats_people_paste()
    {
        $this->employee('juan@cpsu.edu.ph');
        $body = preg_replace('/-----[A-Z ]+-----|\s+/', '', self::PUBLIC_KEY);

        foreach ([
            'base64 of the PEM' => base64_encode(self::PUBLIC_KEY),
            'the PEM itself' => self::PUBLIC_KEY,
            'the PEM on one line with \n' => str_replace("\n", '\n', self::PUBLIC_KEY),
            'only the PEM body' => $body,
            'quoted' => '"'.base64_encode(self::PUBLIC_KEY).'"',
        ] as $format => $value) {
            config(['services.cpsu_one.public_key' => $value]);
            $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph')))->assertRedirect(route('dashboard'));
            $this->assertTrue(auth()->guard('employee')->check(), "Key given as {$format} was not accepted");
            auth()->guard('employee')->logout();
            $this->travel(1)->seconds(); // a fresh link each round
        }

        config(['services.cpsu_one.public_key' => substr($body, 0, 100)]); // cut off: not a key
        $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph')))->assertRedirect(route('getLogin'));
        $this->assertGuest('employee');
    }

    public function test_without_a_system_code_nobody_is_signed_in()
    {
        $this->employee('juan@cpsu.edu.ph');
        config(['services.cpsu_one.code' => null]);

        $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph')))->assertRedirect(route('getLogin'));
        $this->assertGuest('employee');
    }

    public function test_the_public_key_is_fetched_from_cpsu_one_and_cached()
    {
        // Frozen clock: otherwise, across a second boundary, "now - 1" below equals the first link's time,
        // the two links are identical and the one-time check (correctly) refuses the second.
        $this->freezeTime();
        config(['services.cpsu_one.public_key' => null]);
        Http::fake(['one.cpsu.edu.ph/sso/public-key.pem' => Http::response(self::PUBLIC_KEY)]);
        $employee = $this->employee('juan@cpsu.edu.ph');

        $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph')))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($employee, 'employee');

        auth()->guard('employee')->logout();
        $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph', now()->timestamp - 1)))->assertRedirect(route('dashboard'));
        Http::assertSentCount(1); // the second sign-in used the cached key
    }

    public function test_the_last_good_key_keeps_working_when_cpsu_one_is_unreachable()
    {
        config(['services.cpsu_one.public_key' => null]);
        Http::fake(['one.cpsu.edu.ph/sso/public-key.pem' => Http::response(self::PUBLIC_KEY)]);
        $this->employee('juan@cpsu.edu.ph');
        $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph')))->assertRedirect(route('dashboard'));
        auth()->guard('employee')->logout();

        $this->travel(11)->minutes(); // cached key is due for a refresh
        Http::fake(['*' => Http::response('down', 503)]);
        $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph')))->assertRedirect(route('dashboard'));
        $this->assertAuthenticated('employee');
    }

    public function test_without_any_key_nobody_is_signed_in()
    {
        config(['services.cpsu_one.public_key' => null]);
        Http::fake(['*' => Http::response('down', 503)]);
        $this->employee('juan@cpsu.edu.ph');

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

        $this->get(route('getLogin', $link), $this->json)->assertRedirect(route('cpsu-one-sso', $link));
        $this->get(route('getLogin'), $this->json)
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self' https://one.cpsu.edu.ph");
    }
}
