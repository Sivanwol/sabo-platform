<?php

namespace App\Staff\Settings;

use App\Domain\Credits\FreeCreditGrantSettings;
use App\Domain\Onboarding\PendingOnboardingCleanup;
use App\Models\ApplicationSetting;
use App\Models\User;
use App\Support\MaintenanceModeManager;
use App\Support\PhoneMfaSettings;
use App\Support\PlatformSettings;
use App\Support\ScheduleFrequency;
use App\Support\SmsTemplateRenderer;
use App\Support\SocialLoginSettings;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\ValidationFailed;

/**
 * Staff settings screens. Each group maps to an existing settings class; this only validates and routes.
 */
final class StaffSettingsGroups
{
    private const GROUPS = ['general', 'credit_automation', 'maintenance', 'social_login', 'phone_mfa', 'sms_templates'];

    /**
     * @return array<string, mixed>
     */
    public function get(string $group): array
    {
        return match ($this->known($group)) {
            'general' => (new PlatformSettings)->values(),
            'credit_automation' => $this->creditAutomation(),
            'maintenance' => ['enabled' => (new MaintenanceModeManager)->isEnabled()],
            'social_login' => ['enabled' => (new SocialLoginSettings)->enabled()],
            'phone_mfa' => ['enabled' => (new PhoneMfaSettings)->enabled()],
            'sms_templates' => ['registration_code' => $this->smsRegistrationCode()],
        };
    }

    /**
     * Validate and store one group, then return the stored values.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function save(string $group, array $values, User $actor): array
    {
        $group = $this->known($group);

        match ($group) {
            'general' => $this->saveGeneral($values, $actor),
            'credit_automation' => $this->saveCreditAutomation($values, $actor),
            'maintenance' => (new MaintenanceModeManager)->setEnabled($this->enabled($values), $actor),
            'social_login' => (new SocialLoginSettings)->setEnabled($this->enabled($values), $actor),
            'phone_mfa' => (new PhoneMfaSettings)->setEnabled($this->enabled($values), $actor),
            'sms_templates' => $this->saveSmsTemplates($values, $actor),
        };

        return $this->get($group);
    }

    private function known(string $group): string
    {
        return in_array($group, self::GROUPS, true) ? $group : throw new NotFound;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function enabled(array $values): bool
    {
        return (bool) $this->validated($values, ['enabled' => 'required|boolean'])['enabled'];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function saveGeneral(array $values, User $actor): void
    {
        $data = $this->validated([
            'contact_email' => $values['contact_email'] ?? null,
            'contact_phone' => $values['contact_phone'] ?? null,
            'contact_whatsapp' => $values['contact_whatsapp'] ?? null,
            'default_og_image' => $values['default_og_image'] ?? null,
            'twitter_handle' => $values['twitter_handle'] ?? null,
        ], [
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:40',
            'contact_whatsapp' => 'nullable|string|max:40',
            'default_og_image' => 'nullable|string|max:500',
            'twitter_handle' => 'nullable|string|max:50',
        ]);
        $settings = new PlatformSettings;
        // Site name, SEO tags, logo and footer chrome are not edited here — keep what is stored.
        $settings->save([...$settings->values(), ...$data], $actor);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function saveCreditAutomation(array $values, User $actor): void
    {
        $data = $this->validated($values, [
            'free_grant_enabled' => 'required|boolean',
            'free_grant_credits' => 'required|integer|min:1|max:300',
            'free_grant_frequency' => ['required', Rule::in(ScheduleFrequency::grantFrequencies())],
            'exclude_payment_problems' => 'required|boolean',
            'pending_cleanup_enabled' => 'required|boolean',
            'pending_cleanup_days' => 'required|integer|min:1|max:90',
            'pending_cleanup_frequency' => ['required', Rule::in(ScheduleFrequency::cleanupFrequencies())],
        ]);

        (new FreeCreditGrantSettings)->save([
            'enabled' => $data['free_grant_enabled'],
            'credits' => $data['free_grant_credits'],
            'frequency' => $data['free_grant_frequency'],
            'exclude_payment_problems' => $data['exclude_payment_problems'],
        ], $actor);
        (new PendingOnboardingCleanup)->save([
            'enabled' => $data['pending_cleanup_enabled'],
            'older_than_days' => $data['pending_cleanup_days'],
            'frequency' => $data['pending_cleanup_frequency'],
        ], $actor);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function saveSmsTemplates(array $values, User $actor): void
    {
        $data = $this->validated($values, ['registration_code' => 'required|string|max:500']);

        ApplicationSetting::query()->updateOrCreate(
            ['key' => SmsTemplateRenderer::SETTINGS_KEY],
            ['value' => [SmsTemplateRenderer::REGISTRATION_CODE => $data['registration_code']], 'updated_by_user_id' => $actor->id],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function creditAutomation(): array
    {
        $grant = (new FreeCreditGrantSettings)->values();
        $cleanup = (new PendingOnboardingCleanup)->values();

        return [
            'free_grant_enabled' => $grant['enabled'],
            'free_grant_credits' => $grant['credits'],
            'free_grant_frequency' => $grant['frequency'],
            'exclude_payment_problems' => $grant['exclude_payment_problems'],
            'pending_cleanup_enabled' => $cleanup['enabled'],
            'pending_cleanup_days' => $cleanup['older_than_days'],
            'pending_cleanup_frequency' => $cleanup['frequency'],
            // Read-only run status written by the scheduler.
            'last_run_at' => $grant['last_run_at'],
            'next_expected_run_at' => $grant['next_expected_run_at'],
            'last_granted_count' => $grant['last_granted_count'],
            'last_skipped_count' => $grant['last_skipped_count'],
            'last_failure' => $grant['last_failure'],
        ];
    }

    private function smsRegistrationCode(): string
    {
        $stored = ApplicationSetting::query()->where('key', SmsTemplateRenderer::SETTINGS_KEY)->first()?->value;

        return (string) data_get(
            is_array($stored) ? $stored : [],
            SmsTemplateRenderer::REGISTRATION_CODE,
            config('sms.templates.'.SmsTemplateRenderer::REGISTRATION_CODE, ''),
        );
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function validated(array $values, array $rules): array
    {
        try {
            return Validator::make($values, $rules)->validate();
        } catch (ValidationException $e) {
            $errors = collect($e->errors())
                ->map(fn (array $messages, string $field): array => ['code' => 'invalid', 'message' => $messages[0], 'field' => $field])
                ->values()
                ->all();
            $fields = implode(', ', array_column($errors, 'field'));

            throw new ValidationFailed(
                $fields !== '' ? 'הנתונים אינם תקינים ('.$fields.')' : 'הנתונים אינם תקינים',
                $errors,
            );
        }
    }
}
