<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPush\PushSender;
use Illuminate\Console\Command;

/**
 * Checks the push notification setup on this server and, with --send, sends a
 * test notification and prints what each device's push service answered.
 *
 *   php artisan push:check                          setup + which devices are linked
 *   php artisan push:check --employee=EMP0001 --send  test one employee's devices
 *   php artisan push:check --user=admin@cpsu.edu.ph --send  test one admin account's devices
 *   php artisan push:check --send --all             test every linked device
 */
class CheckPush extends Command
{
    protected $signature = 'push:check
        {--employee= : Only this employee (ID number or username)}
        {--user= : Only this admin-side account (its username)}
        {--send : Send a test notification and show each device\'s result}
        {--list : List each linked device with its account}
        {--apple : Only iPhone / iPad / Mac Safari devices}
        {--all : With --send and no --employee/--user: every linked device}';

    protected $description = 'Check web push setup and test delivery to linked devices';

    public function handle(PushSender $sender): int
    {
        $this->line('<options=bold>Setup</>');
        $public = (string) config('webpush.public_key');
        $subject = (string) config('webpush.subject');
        $problems = 0;

        $problems += $this->check(PushSender::enabled(), 'Push keys (VAPID) configured', 'Set VAPID_PUBLIC_KEY and VAPID_PRIVATE_KEY in .env, then: php artisan config:clear');
        $problems += $this->check(strlen($public) >= 80, 'Public key looks valid', 'VAPID_PUBLIC_KEY should be about 87 characters.');
        $subjectOk = (bool) preg_match('#^(mailto:[^@\s]+@[^@\s]+\.[^@\s]+|https://(?!localhost)[^\s]+)$#i', $subject);
        $problems += $this->check($subjectOk, "Contact (VAPID_SUBJECT) = {$subject}", 'Apple rejects every message unless this is "mailto:someone@domain" or an https:// address that is not localhost.');
        $problems += $this->check(str_starts_with((string) config('app.url'), 'https://'), 'APP_URL is https', 'Phones only allow notifications on https.');
        // Every message is encrypted with a fresh key made exactly like this; if it fails, nothing can be sent.
        $key = function_exists('openssl_pkey_new') ? @openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]) : false;
        $problems += $this->check($key !== false, 'OpenSSL can make encryption keys (prime256v1)', self::OPENSSL_FIX);
        $problems += $this->check(extension_loaded('curl'), 'PHP curl extension', 'Install/enable php-curl.');
        $problems += $this->check(extension_loaded('mbstring'), 'PHP mbstring extension', 'Install/enable php-mbstring.');
        if (!extension_loaded('bcmath') && !extension_loaded('gmp')) {
            $this->line('  <comment>WARN</comment> PHP bcmath / gmp extension (recommended)');
            $this->line('         Sending works without it, but is slower with many devices. Install one, e.g. "dnf install php-bcmath",');
            $this->line('         then restart the web server (systemctl restart php-fpm / httpd).');
        } else {
            $this->line('  <info>OK</info>   PHP bcmath / gmp extension');
        }

        $devices = $this->devices();
        $this->newLine();
        $this->line('<options=bold>Linked devices</>' . ($this->option('employee') || $this->option('user') ? ' (selected account)' : ''));

        if ($devices->isEmpty()) {
            $this->warn('  None. The person must open HRIS on that device and allow notifications'
                . ' (on iPhone: from the app added to the Home Screen).');

            return self::FAILURE;
        }

        foreach ($devices->groupBy(fn ($d) => PushSender::service($d->endpoint)) as $service => $rows) {
            $this->line("  {$service}: {$rows->count()}");
        }

        if ($this->option('list')) {
            $this->newLine();
            foreach ($devices as $device) {
                $this->line(sprintf('  %-34s %s', PushSender::service($device->endpoint), $this->owner($device)));
            }
        }

        if (!$this->option('send')) {
            $this->newLine();
            $this->line('Add --send (with --employee=..., --user=... or --all) to send a test notification.');

            return $problems ? self::FAILURE : self::SUCCESS;
        }
        if (!$this->option('employee') && !$this->option('user') && !$this->option('all')) {
            $this->error('Say who to test: --employee=..., --user=..., or --all.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->line('<options=bold>Test notification</>');
        $results = $sender->deliver($devices, [
            'title' => 'CPSU HRIS test notification',
            'body' => 'If you can see this, HRIS notifications reach this device.',
            'url' => route('dashboard'),
            'tag' => 'hris-test',
        ]);

        foreach ($results as $r) {
            $who = $r['subscription'] ? $this->owner($r['subscription']) : '?';
            $line = sprintf('  %s  %-34s %s  %s', $r['ok'] ? '<info>OK  </info>' : '<error>FAIL</error>', $r['service'], $r['status'] ?? '---', $who);
            $this->line($line);
            if (!$r['ok']) {
                $this->line('        ' . $r['reason']);
                $this->line('        ' . $this->advice($r));
            }
        }

        $ok = collect($results)->where('ok', true)->count();
        $this->newLine();
        $this->line("Accepted for {$ok} of " . count($results) . ' device(s).');
        if ($ok > 0) {
            $this->line('"OK" means the push service accepted it; the device shows it once it is online.'
                . ' Nothing on an accepted iPhone? Check iPhone Settings > Notifications > CPSU HRIS, and Focus / Do Not Disturb.');
        }

        return $ok === count($results) ? self::SUCCESS : self::FAILURE;
    }

    private const OPENSSL_FIX = 'PHP\'s OpenSSL cannot find its config file, so no push can be encrypted. Point OPENSSL_CONF to openssl.cnf'
        . ' (Linux: usually /etc/pki/tls/openssl.cnf or /etc/ssl/openssl.cnf; XAMPP: C:\\xampp\\php\\extras\\ssl\\openssl.cnf)'
        . ' for both the web server and the cron, e.g. "SetEnv OPENSSL_CONF ..." in Apache / "env[OPENSSL_CONF] = ..." in php-fpm, then restart.';

    private function check(bool $ok, string $label, string $fix): int
    {
        $this->line(($ok ? '  <info>OK</info>   ' : '  <error>FAIL</error> ') . $label);
        if (!$ok) {
            $this->line('         ' . $fix);
        }

        return $ok ? 0 : 1;
    }

    private function devices()
    {
        $query = PushSubscription::query();

        if ($id = $this->option('employee')) {
            $employee = Employee::where('emp_ID', $id)->orWhere('username', $id)->first();
            $query->where('subscriber_type', PushSubscription::TYPE_EMPLOYEE)->where('subscriber_id', $employee->id ?? 0);
        } elseif ($id = $this->option('user')) {
            $user = User::where('username', $id)->first();
            $query->where('subscriber_type', PushSubscription::TYPE_USER)->where('subscriber_id', $user->id ?? 0);
        }

        if ($this->option('apple')) {
            $query->where('endpoint', 'like', '%push.apple.com%');
        }

        return $query->orderByDesc('updated_at')->get();
    }

    private function owner(PushSubscription $sub): string
    {
        $model = $sub->subscriber_type === PushSubscription::TYPE_EMPLOYEE ? Employee::find($sub->subscriber_id) : User::find($sub->subscriber_id);
        $name = $model ? trim(($model->fname ?? '') . ' ' . ($model->lname ?? '')) : '';

        return ($model->emp_ID ?? $model->username ?? "#{$sub->subscriber_id}") . ($name ? " {$name}" : '')
            . ' - linked ' . optional($sub->updated_at)->format('M j, Y');
    }

    private function advice(array $r): string
    {
        $text = strtolower($r['reason']);

        return match (true) {
            str_contains($text, 'local key') => self::OPENSSL_FIX,
            str_contains($text, 'gmp or bcmath') => 'Old HRIS code stopped on a harmless notice. Update HRIS (git pull, php artisan optimize:clear) and try again.',
            str_starts_with($text, 'could not send') => 'HRIS stopped before contacting the push service; the message above says why. See storage/logs/laravel.log.',
            $r['removed'] => 'This link was dead (app removed, permission turned off, or made with old keys) and was deleted. The device re-links itself the next time HRIS is opened on it.',
            str_contains($text, 'badjwttoken') || str_contains($text, 'jwt') => 'Apple rejected the server\'s signature: check VAPID_SUBJECT (mailto:...), that the keys in .env are a matching pair, and the server clock.',
            $r['status'] === 413 => 'The message was too large.',
            $r['status'] === 429 => 'Too many messages: the push service is rate-limiting. Try again later.',
            $r['status'] === null => 'No answer from the push service: check that this server can reach the internet over https (firewall / proxy).',
            default => 'See storage/logs/laravel.log for details.',
        };
    }
}
