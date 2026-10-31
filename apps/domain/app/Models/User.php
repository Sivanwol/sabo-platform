<?php

namespace App\Models;

use App\Domain\Auth\EmailVerificationCodeService;
use App\Domain\Onboarding\PendingOnboardingCleanup;
use App\Support\PublicNumberGenerator;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'first_name',
    'last_name',
    'name',
    'email',
    'phone',
    'birth_date',
    'gender',
    'address_line',
    'terms_accepted_at',
    'marketing_opt_in',
    'residential_city_id',
    'residential_street',
    'residential_building_number',
    'public_number',
    'password',
    'must_change_password',
    'password_changed_at',
    'account_type',
    'user_type',
    'unlimited_access',
    'registration_source',
    'status',
    'onboarding_completed_at',
    'onboarding_expires_at',
    'onboarding_password_confirmed_at',
    'suspended_at',
    'suspended_until',
    'banned_at',
    'ban_targets',
    'moderation_reason',
    'moderated_by_user_id',
])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, Prunable;

    public $incrementing = false;

    protected $keyType = 'string';

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->id ??= (string) Str::uuid();
            if (blank($user->name)) {
                $user->name = trim("{$user->first_name} {$user->last_name}");
            }
            if (blank($user->public_number)) {
                $user->public_number = PublicNumberGenerator::generate();
            }
        });
    }

    /**
     * Default avatar (Gravatar by email, falling back to a neutral mystery-person).
     *
     * @return Attribute<string, never>
     */
    protected function avatar(): Attribute
    {
        return Attribute::get(function (): string {
            $hash = md5(strtolower(trim((string) $this->email)));

            return "https://www.gravatar.com/avatar/{$hash}?s=160&d=mp";
        });
    }

    public function advertiserProfile(): HasOne
    {
        return $this->hasOne(AdvertiserProfile::class);
    }

    public function residentialCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'residential_city_id');
    }

    public function courierProfile(): HasOne
    {
        return $this->hasOne(CourierProfile::class);
    }

    public function moderationEvents(): HasMany
    {
        return $this->hasMany(UserModerationEvent::class, 'target_user_id');
    }

    public function performedModerationEvents(): HasMany
    {
        return $this->hasMany(UserModerationEvent::class, 'actor_user_id');
    }

    public function monthlyCreditOverride(): HasOne
    {
        return $this->hasOne(MonthlyCreditOverride::class);
    }

    public function securityEvents(): HasMany
    {
        return $this->hasMany(UserSecurityEvent::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(UserSession::class);
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function hasPassword(): bool
    {
        return filled($this->password);
    }

    public function loginMethodsCount(): int
    {
        return ($this->hasPassword() ? 1 : 0) + $this->socialAccounts()->count();
    }

    public function isGdprDeleted(): bool
    {
        return $this->gdpr_deleted_at !== null;
    }

    public function scopeWithoutGdprDeleted(Builder $query): void
    {
        $query->whereNull('gdpr_deleted_at');
    }

    public function isAdvertiserUser(): bool
    {
        return $this->hasRole('advertiser_user');
    }

    public function isDeliveryUser(): bool
    {
        return $this->hasAnyRole(['delivery_user', 'courier']);
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin', 'operator']);
    }

    public function hasCompletedOnboarding(): bool
    {
        return $this->onboarding_completed_at !== null;
    }

    public function needsOnboarding(): bool
    {
        return in_array($this->status, ['pending', 'inactive'], true)
            || ! $this->hasCompletedOnboarding();
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended' || $this->suspended_at !== null;
    }

    public function isBanned(): bool
    {
        return $this->status === 'banned' || $this->banned_at !== null;
    }

    public function canAuthenticate(): bool
    {
        return ! $this->isSuspended() && ! $this->isBanned();
    }

    public function needsAccountSetup(): bool
    {
        return $this->must_change_password || ! $this->hasVerifiedEmail();
    }

    public function sendEmailVerificationNotification(): void
    {
        $codes = app(EmailVerificationCodeService::class);

        $codes->send($this, manual: request()->routeIs('verification.send'));

        $expiresAt = $codes->latestPendingCodeExpiresAt($this);

        if ($expiresAt !== null && request()->hasSession()) {
            request()->session()->put('email_verification_code_expires_at', $expiresAt->toIso8601String());
        }
    }

    /**
     * Domain does not send mail. Requestors email reset links via platform-api.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        // no-op — Password::broker()->createToken is used; requestor sends mail
    }

    public function prunable(): Builder
    {
        return app(PendingOnboardingCleanup::class)->stalePendingUsersQuery();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'birth_date' => 'date',
            'terms_accepted_at' => 'datetime',
            'marketing_opt_in' => 'boolean',
            'unlimited_access' => 'boolean',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'onboarding_completed_at' => 'datetime',
            'onboarding_expires_at' => 'datetime',
            'onboarding_password_confirmed_at' => 'datetime',
            'suspended_at' => 'datetime',
            'suspended_until' => 'datetime',
            'banned_at' => 'datetime',
            'ban_targets' => 'array',
            'deletion_requested_at' => 'datetime',
            'deletion_scheduled_at' => 'datetime',
            'gdpr_deleted_at' => 'datetime',
            'gdpr_delete' => 'boolean',
        ];
    }
}
