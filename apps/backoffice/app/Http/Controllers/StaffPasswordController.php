<?php

namespace App\Http\Controllers;

use App\Grpc\DomainGateway;
use App\Support\StaffAdminMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Exceptions\ValidationFailed;

/**
 * Guest forgot/reset password. Backoffice requestor emails via platform-api.
 */
final class StaffPasswordController extends Controller
{
    public function showForgot(): View
    {
        return view('auth.forgot-password');
    }

    public function sendForgot(Request $request, DomainGateway $domain, StaffAdminMail $mail): RedirectResponse
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        $request->validate(['email' => ['required', 'email']]);

        try {
            $payload = $domain->requestPasswordReset($email);
            if ($payload['found'] && $payload['token'] !== '') {
                if (! $mail->sendPasswordReset($payload['email'], $payload['name'], $payload['token'])) {
                    return back()->withErrors(['email' => __('auth.staff_mail_failed')]);
                }
            }
        } catch (ProviderFailed|ValidationFailed|Forbidden) {
            return back()->withErrors(['email' => __('auth.staff_mail_failed')]);
        }

        return back()->with('status', __('auth.forgot_password_sent'));
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request, DomainGateway $domain): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            $domain->confirmPasswordReset(
                strtolower($data['email']),
                $data['token'],
                $data['password'],
                $data['password_confirmation'],
            );
        } catch (Forbidden|ProviderFailed|ValidationFailed) {
            return back()->withErrors(['email' => __('auth.staff_login_code_invalid')])->withInput();
        }

        return redirect('/admin/login')->with('status', __('auth.reset_password_success'));
    }
}
