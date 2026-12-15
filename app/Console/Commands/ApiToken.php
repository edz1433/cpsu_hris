<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Issue, list and revoke Sanctum tokens for the /api/v1 endpoints.
 * One token opens every v1 route (routes/api/v1.php has no per-route abilities).
 *
 *   php artisan api:token create --user=hrisadmin@cpsu.edu.ph --name="General system"
 *   php artisan api:token list
 *   php artisan api:token revoke --id=12
 */
class ApiToken extends Command
{
    protected $signature = 'api:token
        {action : create, list or revoke}
        {--user= : Owner of a new token: a user ID or username}
        {--name= : Label for a new token, e.g. the calling system}
        {--id= : Token ID to revoke}';

    protected $description = 'Create, list or revoke API v1 (Sanctum) tokens';

    public function handle(): int
    {
        return match ($this->argument('action')) {
            'create' => $this->create(),
            'list'   => $this->listTokens(),
            'revoke' => $this->revoke(),
            default  => $this->failWith('Action must be create, list or revoke.'),
        };
    }

    private function create(): int
    {
        $owner = (string) $this->option('user');
        $name = trim((string) $this->option('name'));

        if ($owner === '' || $name === '') {
            return $this->failWith('create needs --user and --name.');
        }

        $user = ctype_digit($owner)
            ? User::find((int) $owner)
            : User::where('username', $owner)->first();
        if (! $user) {
            return $this->failWith("No user found for \"{$owner}\".");
        }

        $token = $user->createToken($name);

        $this->info("Token #{$token->accessToken->id} \"{$name}\" created for {$user->username}.");
        $this->line('Copy it now; it is not shown again:');
        $this->newLine();
        $this->line($token->plainTextToken);
        $this->newLine();
        $this->line('Send it as: Authorization: Bearer <token>');

        return self::SUCCESS;
    }

    private function listTokens(): int
    {
        $rows = PersonalAccessToken::query()
            ->orderBy('id')
            ->get()
            ->map(function ($t) {
                $owner = $t->tokenable_type === User::class
                    ? (User::find($t->tokenable_id)->username ?? "#{$t->tokenable_id}")
                    : class_basename($t->tokenable_type)." #{$t->tokenable_id}";

                return [
                    $t->id,
                    $t->name,
                    $owner,
                    optional($t->last_used_at)->toDateTimeString() ?? 'never',
                    optional($t->expires_at)->toDateString() ?? $this->defaultExpiry($t),
                ];
            });

        if ($rows->isEmpty()) {
            $this->warn('No API tokens.');

            return self::SUCCESS;
        }

        $this->table(['ID', 'Name', 'Owner', 'Last used', 'Expires'], $rows->all());

        return self::SUCCESS;
    }

    private function revoke(): int
    {
        $token = PersonalAccessToken::find((int) $this->option('id'));
        if (! $token) {
            return $this->failWith('No token with that --id. Run "php artisan api:token list" to see the IDs.');
        }

        $token->delete();
        $this->info("Token #{$token->id} ({$token->name}) revoked.");

        return self::SUCCESS;
    }

    /** Sanctum's global expiration (minutes after creation) when the token has none of its own. */
    private function defaultExpiry(PersonalAccessToken $t): string
    {
        $minutes = config('sanctum.expiration');

        return $minutes ? $t->created_at->addMinutes($minutes)->toDateString() : 'never';
    }

    private function failWith(string $message): int
    {
        $this->error($message);

        return self::FAILURE;
    }
}
