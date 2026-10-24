<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Ops staff bootstrap. Console access is the gate. Emails via platform-api as requestor.
 */
class StaffUserCommand extends Command
{
    protected $signature = 'staff:user
        {action : add|scramble|set-role}
        {--email= : Staff email}
        {--role= : operator|admin|super_admin}
        {--name= : Display name (add)}
        {--no-mail : Skip platform-api send}';

    protected $description = 'Add, scramble, or set-role for staff users (requestor emails via platform-api)';

    /** @var list<string> */
    private const STAFF_ROLES = ['operator', 'admin', 'super_admin'];

    public function handle(): int
    {
        $action = strtolower((string) $this->argument('action'));
        $email = strtolower(trim((string) $this->option('email')));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('--email is required and must be valid');

            return self::FAILURE;
        }

        return match ($action) {
            'add' => $this->add($email),
            'scramble' => $this->scramble($email),
            'set-role' => $this->setRole($email),
            default => $this->invalidAction($action),
        };
    }

    private function invalidAction(string $action): int
    {
        $this->error("Unknown action [{$action}]. Use add|scramble|set-role.");

        return self::FAILURE;
    }

    private function add(string $email): int
    {
        $role = $this->requireRole();
        if ($role === null) {
            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('Email already in use');

            return self::FAILURE;
        }

        Role::findOrCreate($role, 'web');
        $name = trim((string) $this->option('name')) ?: $email;

        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make(Str::password()),
            'status' => 'pending',
            'must_change_password' => true,
            'password_changed_at' => null,
            'email_verified_at' => now(),
        ]);
        $user->syncRoles([$role]);

        $token = Password::broker()->createToken($user);
        $this->info("Created {$email} as {$role}");

        return $this->mailReset($user, $token);
    }

    private function scramble(string $email): int
    {
        $user = $this->staffByEmail($email);
        if ($user === null) {
            return self::FAILURE;
        }

        $user->forceFill([
            'password' => Hash::make(Str::password()),
            'must_change_password' => true,
            'password_changed_at' => null,
        ])->save();

        $token = Password::broker()->createToken($user);
        $this->info("Scrambled password for {$email}");

        return $this->mailReset($user, $token);
    }

    private function setRole(string $email): int
    {
        $role = $this->requireRole();
        if ($role === null) {
            return self::FAILURE;
        }

        $user = $this->staffByEmail($email);
        if ($user === null) {
            return self::FAILURE;
        }

        $wasSuper = $user->hasRole('super_admin');
        if ($wasSuper && $role !== 'super_admin' && $this->superAdminCount() <= 1) {
            $this->error('Cannot demote the last super_admin');

            return self::FAILURE;
        }

        Role::findOrCreate($role, 'web');
        $user->syncRoles([$role]);
        $this->info("Set {$email} role to {$role}");

        return self::SUCCESS;
    }

    private function requireRole(): ?string
    {
        $role = trim((string) $this->option('role'));
        if (! in_array($role, self::STAFF_ROLES, true)) {
            $this->error('--role must be one of: '.implode(', ', self::STAFF_ROLES));

            return null;
        }

        return $role;
    }

    private function staffByEmail(string $email): ?User
    {
        $user = User::query()->where('email', $email)->first();
        if ($user === null || ! $user->hasAnyRole(self::STAFF_ROLES)) {
            $this->error('Staff user not found');

            return null;
        }

        return $user;
    }

    private function superAdminCount(): int
    {
        return User::query()->role('super_admin')->count();
    }

    private function mailReset(User $user, string $token): int
    {
        if ($this->option('no-mail')) {
            $this->warn('Skipped mail (--no-mail). Token: '.$token);

            return self::SUCCESS;
        }

        $base = rtrim((string) (getenv('BACKOFFICE_PUBLIC_URL') ?: config('app.url')), '/');
        $url = $base.'/reset-password/'.rawurlencode($token).'?email='.rawurlencode((string) $user->email);

        $accepted = $this->sendViaPlatformApi([
            'kind' => 'admin',
            'template' => 'password-reset',
            'to' => (string) $user->email,
            'data' => [
                'name' => (string) ($user->name ?: $user->email),
                'reset_url' => $url,
            ],
        ]);

        if (! $accepted) {
            $this->error('platform-api did not accept the mail. Try again in a few minutes.');
            $this->line('Reset URL: '.$url);

            return self::FAILURE;
        }

        $this->info('Reset email accepted by platform-api');

        return self::SUCCESS;
    }

    /**
     * @param  array{kind: string, template: string, to: string, data: array<string, string>}  $payload
     */
    private function sendViaPlatformApi(array $payload): bool
    {
        $addr = (string) (getenv('PLATFORM_API_GRPC_ADDR') ?: 'platform-api:9002');
        [$host, $port] = array_pad(explode(':', $addr, 2), 2, '9002');

        $socket = @stream_socket_client(sprintf('tcp://%s:%d', $host, (int) $port), $errno, $errstr, 5);
        if ($socket === false) {
            $this->error("platform-api unreachable: {$errstr} ({$errno})");

            return false;
        }

        fwrite($socket, (string) json_encode([
            'service' => 'MailService',
            'rpc' => 'Send',
            'caller' => 'BACKOFFICE',
            'payload' => $payload,
        ])."\n");

        $line = fgets($socket);
        fclose($socket);

        $decoded = $line === false ? null : json_decode($line, true);

        return is_array($decoded)
            && ($decoded['ok'] ?? false) === true
            && (bool) ($decoded['result']['accepted'] ?? false);
    }
}
