<?php

namespace App\Filament\Auth;

use App\Auth\StaffDeviceCookie;
use App\Auth\StaffUserProvider;
use App\Grpc\DomainGateway;
use App\Models\StaffUser;
use App\Support\StaffAdminMail;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Exceptions\ValidationFailed;

/**
 * Staff login + MFA. Domain issues OTP; this page emails it via platform-api.
 */
class StaffLogin extends BaseLogin
{
    public bool $awaitingCode = false;

    public function authenticate(): ?LoginResponse
    {
        if ($this->awaitingCode) {
            return $this->submitCode();
        }

        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $remember = (bool) ($data['remember'] ?? false);

        try {
            $row = app(DomainGateway::class)->authenticateStaff(
                $email,
                $password,
                StaffDeviceCookie::read(request()),
            );
        } catch (Forbidden|ProviderFailed|ValidationFailed) {
            $this->throwFailureValidationException();
        }

        $staff = StaffUser::fromAuthRow($row);

        if (! $staff->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            $this->throwFailureValidationException();
        }

        if (! ($row['mfa_required'] ?? false)) {
            return $this->completeLogin($staff, $remember);
        }

        session([
            'staff_login.pending' => $staff->toAuthRow(),
            'staff_login.remember' => $remember,
        ]);

        if (! $this->issueAndMailCode($staff->id)) {
            session()->forget(['staff_login.pending', 'staff_login.remember']);
            Notification::make()
                ->title(__('auth.staff_mail_failed'))
                ->danger()
                ->send();

            return null;
        }

        $this->awaitingCode = true;

        Notification::make()
            ->title(__('auth.staff_login_code_sent'))
            ->success()
            ->send();

        return null;
    }

    public function submitCode(): ?LoginResponse
    {
        try {
            $this->rateLimit(5, method: 'submitCode');
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $pending = session('staff_login.pending');
        if (! is_array($pending) || ($pending['user_id'] ?? '') === '') {
            $this->awaitingCode = false;

            throw ValidationException::withMessages([
                'data.code' => __('auth.staff_login_session_expired'),
            ]);
        }

        $code = (string) ($this->form->getState()['code'] ?? '');
        $deviceKey = StaffDeviceCookie::mintAndQueue();

        try {
            $row = app(DomainGateway::class)->verifyStaffLoginCode(
                (string) $pending['user_id'],
                $code,
                $deviceKey,
            );
        } catch (Forbidden|ProviderFailed|ValidationFailed) {
            throw ValidationException::withMessages([
                'data.code' => __('auth.staff_login_code_invalid'),
            ]);
        }

        $remember = (bool) session('staff_login.remember', false);
        session()->forget(['staff_login.pending', 'staff_login.remember']);

        return $this->completeLogin(StaffUser::fromAuthRow($row), $remember);
    }

    public function resendCode(): void
    {
        $pending = session('staff_login.pending');
        if (! is_array($pending) || ($pending['user_id'] ?? '') === '') {
            $this->awaitingCode = false;

            return;
        }

        if (! $this->issueAndMailCode((string) $pending['user_id'])) {
            Notification::make()
                ->title(__('auth.staff_mail_failed'))
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title(__('auth.staff_login_code_sent'))
            ->success()
            ->send();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getEmailFormComponent()->visible(fn (): bool => ! $this->awaitingCode),
                $this->getPasswordFormComponent()->visible(fn (): bool => ! $this->awaitingCode),
                $this->getRememberFormComponent()->visible(fn (): bool => ! $this->awaitingCode),
                $this->getCodeFormComponent()->visible(fn (): bool => $this->awaitingCode),
            ]);
    }

    protected function getCodeFormComponent(): Component
    {
        return TextInput::make('code')
            ->label(__('auth.staff_login_code_label'))
            ->required(fn (): bool => $this->awaitingCode)
            ->autocomplete('one-time-code')
            ->extraInputAttributes(['inputmode' => 'numeric']);
    }

    /**
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        if ($this->awaitingCode) {
            return [
                Action::make('submitCode')
                    ->label(__('auth.staff_login_submit'))
                    ->submit('submitCode'),
                Action::make('resendCode')
                    ->label(__('auth.staff_login_resend'))
                    ->link()
                    ->action('resendCode'),
            ];
        }

        return [
            $this->getAuthenticateFormAction(),
            Action::make('forgotPassword')
                ->label(__('auth.forgot_password'))
                ->link()
                ->url(url('/forgot-password')),
        ];
    }

    private function issueAndMailCode(string $userId): bool
    {
        try {
            $issued = app(DomainGateway::class)->sendStaffLoginCode($userId);
        } catch (Forbidden|ProviderFailed|ValidationFailed) {
            return false;
        }

        try {
            return app(StaffAdminMail::class)->sendStaffLoginCode($issued);
        } catch (ProviderFailed) {
            return false;
        }
    }

    private function completeLogin(StaffUser $user, bool $remember): LoginResponse
    {
        session([StaffUserProvider::SESSION_KEY => $user->toAuthRow()]);
        Filament::auth()->login($user, $remember);
        session()->regenerate();

        return app(LoginResponse::class);
    }
}
