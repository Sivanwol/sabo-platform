<?php

namespace App\Grpc;

use App\Models\User;
use App\Models\UserSession;
use App\Support\CurrentStaffActor;
use App\Support\StaffAuthorizer;
use App\Support\StaffRoleHierarchy;
use App\Support\UserModerationManager;
use App\Support\UserProfileConsistency;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\Models\Role;

/**
 * Suspend, release, ban, password reset and role change. Admin and above only, on lower roles only;
 * nobody moderates themselves. A refused attempt is kept in the moderation log.
 */
final class StaffModerationHandler
{
    private const REASON_CATEGORIES = ['behavior', 'ads', 'security', 'other'];

    private const BAN_TARGETS = ['email', 'phone', 'both'];

    public function __construct(
        private readonly StaffAuthorizer $staff = new StaffAuthorizer,
        private readonly UserModerationManager $moderation = new UserModerationManager(new StaffRoleHierarchy),
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{id: string, status: string}
     */
    public function suspend(array $payload): array
    {
        [$actor, $target] = $this->authorize($payload);
        $reason = $this->reason($payload, required: true);
        $category = $this->choice($payload, 'reason_category', self::REASON_CATEGORIES);
        $until = trim((string) ($payload['suspended_until'] ?? ''));
        if ($target->isSuspended()) {
            throw $this->invalid('user_id', 'המשתמש כבר מושעה');
        }
        if ($until !== '' && rescue(fn () => Carbon::parse($until), report: false) === null) {
            throw $this->invalid('suspended_until', 'תאריך לא תקין');
        }

        $this->moderation->suspend($actor, $target, $reason, $category, $until === '' ? null : $until);

        return $this->result($target);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{id: string, status: string}
     */
    public function release(array $payload): array
    {
        [$actor, $target] = $this->authorize($payload);
        if (! $target->isSuspended()) {
            throw $this->invalid('user_id', 'המשתמש אינו מושעה');
        }

        $this->moderation->release($actor, $target, $this->reason($payload, required: false));

        return $this->result($target);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{id: string, status: string}
     */
    public function ban(array $payload): array
    {
        [$actor, $target] = $this->authorize($payload);
        $reason = $this->reason($payload, required: true);
        $category = $this->choice($payload, 'reason_category', self::REASON_CATEGORIES);
        $targets = $this->choice($payload, 'ban_targets', self::BAN_TARGETS);
        if ($target->isBanned()) {
            throw $this->invalid('user_id', 'המשתמש כבר חסום');
        }

        $this->moderation->ban($actor, $target, $targets, $reason, $category);

        return $this->result($target);
    }

    /**
     * Issue a reset token for the requestor to email via platform-api.
     *
     * @param  array<string, mixed>  $payload
     * @return array{id: string, status: string, email: string, name: string, reset_token: string}
     */
    public function sendPasswordReset(array $payload): array
    {
        [$actor, $target] = $this->authorize($payload);

        $token = Password::broker()->createToken($target);
        $this->moderation->record($actor, $target, 'password_reset_link_sent', $target->status, $target->status, metadata: ['password_status' => 'token_issued']);

        return [
            ...$this->result($target),
            'email' => (string) $target->email,
            'name' => (string) ($target->name ?: $target->email),
            'reset_token' => $token,
        ];
    }

    /**
     * Create a user the actor may assign a role to. Temporary password + reset mail.
     *
     * @param  array<string, mixed>  $payload
     * @return array{id: string, status: string}
     */
    public function createUser(array $payload): array
    {
        $wire = CurrentStaffActor::require();
        $actor = $this->staff->requireStaff($wire);
        $name = trim((string) ($payload['name'] ?? ''));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $role = trim((string) ($payload['role'] ?? ''));

        if ($name === '') {
            throw $this->invalid('name', 'יש להזין שם');
        }
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw $this->invalid('email', 'כתובת דוא״ל לא תקינה');
        }
        $this->staff->requireCanAssignRole($wire, $role);

        try {
            Role::findByName($role, 'web');
        } catch (RoleDoesNotExist) {
            throw $this->invalid('role', 'התפקיד אינו קיים');
        }

        if (User::query()->where('email', $email)->exists()) {
            throw $this->invalid('email', 'כתובת הדוא״ל כבר בשימוש');
        }

        $accountType = match ($role) {
            'advertiser_user' => 'advertiser',
            'delivery_user' => 'delivery',
            default => null,
        };

        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make(Str::password()),
            'account_type' => $accountType,
            'status' => 'pending',
            'must_change_password' => true,
            'password_changed_at' => null,
        ]);
        $user->syncRoles([$role]);

        $token = Password::broker()->createToken($user);

        $this->moderation->record(
            $actor,
            $user,
            'user_created',
            null,
            $user->status,
            metadata: ['role' => $role, 'password_status' => 'token_issued'],
        );
        $this->staff->log($actor, 'staff.user.created', $user, ['id' => $user->id, 'role' => $role]);

        return [
            ...$this->result($user),
            'email' => (string) $user->email,
            'name' => (string) ($user->name ?: $user->email),
            'reset_token' => $token,
        ];
    }

    /**
     * Start a platform impersonation session ("Log As"). Token is returned for platform-api cookies.
     *
     * @param  array<string, mixed>  $payload
     * @return array{id: string, status: string, impersonation_token: string}
     */
    public function startImpersonation(array $payload): array
    {
        [$actor, $target] = $this->authorize($payload);
        if (! $target->canAuthenticate()) {
            throw $this->invalid('user_id', 'המשתמש אינו יכול להתחבר');
        }

        $token = Str::random(64);
        $returnUrl = rtrim((string) env('BACKOFFICE_PUBLIC_URL', 'http://localhost:8001'), '/').'/admin/users';
        $expiresAt = now()->addHours(2);

        UserSession::query()->create([
            'user_id' => $target->id,
            'session_id' => hash('sha256', $token),
            'impersonator_user_id' => $actor->id,
            'return_url' => $returnUrl,
            'last_activity_at' => now(),
            'expires_at' => $expiresAt,
        ]);

        activity()
            ->causedBy($actor)
            ->performedOn($target)
            ->withProperties(['target_user_id' => $target->id])
            ->log('user_impersonation_started');

        $this->moderation->record(
            actor: $actor,
            target: $target,
            action: 'impersonation_started',
            statusFrom: $target->status,
            statusTo: $target->status,
        );

        return [
            ...$this->result($target),
            'impersonation_token' => $token,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{id: string, status: string}
     */
    public function setRole(array $payload): array
    {
        [$actor, $target] = $this->authorize($payload);
        $role = trim((string) ($payload['role'] ?? ''));
        // super_admin can never be assigned; the hierarchy also stops assigning a role at or above the actor's.
        $this->staff->requireCanAssignRole(CurrentStaffActor::require(), $role);

        try {
            Role::findByName($role, 'web');
        } catch (RoleDoesNotExist) {
            throw $this->invalid('role', 'התפקיד אינו קיים');
        }

        $previous = $target->roles()->pluck('name')->all();
        $target->syncRoles([$role]);
        $this->moderation->record($actor, $target, 'role_updated', $target->status, $target->status, metadata: ['previous_roles' => $previous, 'new_role' => $role]);

        $profiles = new UserProfileConsistency;
        if ($target->advertiserProfile) {
            $profiles->syncAdvertiserProfile($target->advertiserProfile);
        }
        if ($target->courierProfile) {
            $profiles->syncCourierProfile($target->courierProfile);
        }

        return $this->result($target);
    }

    /**
     * Staff actor plus a target they may moderate.
     *
     * @param  array<string, mixed>  $payload
     * @return array{0: User, 1: User}
     */
    private function authorize(array $payload): array
    {
        $wire = CurrentStaffActor::require();
        $actor = $this->staff->requireStaff($wire);
        $target = User::query()->find((string) ($payload['user_id'] ?? '')) ?? throw new NotFound;

        try {
            $this->staff->requireCanMutate($wire, $target);
        } catch (Forbidden $e) {
            $this->moderation->record($actor, $target, 'blocked_staff_action', $target->status, $target->status, reason: 'Hierarchy denied this moderation action.');

            throw $e;
        }

        return [$actor, $target];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function reason(array $payload, bool $required): ?string
    {
        $reason = trim((string) ($payload['reason'] ?? ''));
        if ($required && $reason === '') {
            throw $this->invalid('reason', 'יש להזין סיבה');
        }
        if (mb_strlen($reason) > 1000) {
            throw $this->invalid('reason', 'הסיבה ארוכה מדי');
        }

        return $reason === '' ? null : $reason;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $allowed
     */
    private function choice(array $payload, string $field, array $allowed): string
    {
        $value = (string) ($payload[$field] ?? '');

        return in_array($value, $allowed, true) ? $value : throw $this->invalid($field, 'ערך לא תקין');
    }

    private function invalid(string $field, string $message): ValidationFailed
    {
        return new ValidationFailed($message, [['code' => 'invalid', 'message' => $message, 'field' => $field]]);
    }

    /**
     * @return array{id: string, status: string}
     */
    private function result(User $target): array
    {
        return ['id' => (string) $target->id, 'status' => (string) $target->fresh()?->status];
    }
}
