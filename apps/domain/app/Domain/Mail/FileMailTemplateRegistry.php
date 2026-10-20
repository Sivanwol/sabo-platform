<?php

namespace App\Domain\Mail;

use App\Domain\Mail\Exceptions\MailTemplateNotFoundException;

class FileMailTemplateRegistry
{
    public function get(string $key): FileMailTemplate
    {
        return $this->templates()[$key] ?? throw MailTemplateNotFoundException::forKey($key);
    }

    /**
     * @return array<string, FileMailTemplate>
     */
    public function templates(): array
    {
        return [
            'auth.email_verification' => new FileMailTemplate(
                key: 'auth.email_verification',
                subject: 'אימות כתובת האימייל שלך',
                htmlView: 'mail.templates.auth.email-verification',
                textView: 'mail.templates.auth.email-verification-text',
            ),
            'auth.staff_login' => new FileMailTemplate(
                key: 'auth.staff_login',
                subject: 'קוד התחברות לאזור הניהול',
                htmlView: 'mail.templates.auth.staff-login',
                textView: 'mail.templates.auth.staff-login-text',
            ),
            'auth.onboarding_email_code' => new FileMailTemplate(
                key: 'auth.onboarding_email_code',
                subject: 'קוד האימות שלך',
                htmlView: 'mail.templates.auth.onboarding-email-code',
                textView: 'mail.templates.auth.onboarding-email-code-text',
            ),
            'auth.password_reset' => new FileMailTemplate(
                key: 'auth.password_reset',
                subject: 'הגדרת סיסמה לחשבון שלך',
                htmlView: 'mail.templates.auth.password-reset',
                textView: 'mail.templates.auth.password-reset-text',
                actionLabel: 'הגדרת סיסמה',
                actionUrlContextKey: 'reset_url',
            ),
            'auth.social_link' => new FileMailTemplate(
                key: 'auth.social_link',
                subject: 'אישור קישור חשבון',
                htmlView: 'mail.templates.auth.social-link',
                textView: 'mail.templates.auth.social-link-text',
                actionLabel: 'אישור ואימות',
                actionUrlContextKey: 'confirm_url',
            ),
            'fulfillment.export_ready' => new FileMailTemplate(
                key: 'fulfillment.export_ready',
                subject: 'ייצוא לידים למודעה {{ ad.public_number }}',
                htmlView: 'mail.templates.fulfillment.export-ready',
                textView: 'mail.templates.fulfillment.export-ready-text',
            ),
            'onboarding.welcome_advertiser' => new FileMailTemplate(
                key: 'onboarding.welcome_advertiser',
                subject: 'ברוכים הבאים — איך מפרסמים משלוח ראשון',
                htmlView: 'mail.templates.onboarding.welcome-advertiser',
                textView: 'mail.templates.onboarding.welcome-advertiser-text',
                actionLabel: 'יצירת מודעה ראשונה',
                actionUrlContextKey: 'action_url',
            ),
            'onboarding.welcome_delivery' => new FileMailTemplate(
                key: 'onboarding.welcome_delivery',
                subject: 'ברוכים הבאים — איך מתחילים לעבוד כשליח',
                htmlView: 'mail.templates.onboarding.welcome-delivery',
                textView: 'mail.templates.onboarding.welcome-delivery-text',
                actionLabel: 'ללוח המודעות',
                actionUrlContextKey: 'action_url',
            ),
        ];
    }
}
