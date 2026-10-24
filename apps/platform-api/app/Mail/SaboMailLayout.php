<?php

namespace App\Mail;

/**
 * Wraps body HTML in Sabo-branded RTL chrome (logo + cream/yellow theme).
 */
final class SaboMailLayout
{
    public function wrap(string $subjectLine, string $bodyHtml, string $brandLine = 'סאבו'): string
    {
        $logoPath = resource_path('mail/brand/logo-mark.png');
        $logoSrc = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : '';

        $logoImg = $logoSrc !== ''
            ? '<img src="'.$logoSrc.'" alt="סאבו" width="48" height="48" style="display:block;margin:0 0 12px auto;">'
            : '';

        $brand = htmlspecialchars($brandLine, ENT_QUOTES, 'UTF-8');
        $subject = htmlspecialchars($subjectLine, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="he" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$subject}</title>
</head>
<body style="font-family:Arial,sans-serif;background:#fff7eb;color:#1e1e1e;margin:0;padding:0;">
<main style="max-width:640px;margin:0 auto;padding:32px 16px;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#ffffff;border:1px solid #e8e8e8;border-radius:12px;overflow:hidden;">
<tr>
<td style="padding:20px 28px;background:#ffc800;text-align:right;">
{$logoImg}
<div style="font-size:14px;font-weight:800;color:#1e1e1e;letter-spacing:0.02em;">{$brand}</div>
</td>
</tr>
<tr>
<td style="padding:20px 28px 8px;text-align:right;">
<h1 style="font-size:22px;line-height:1.35;color:#1e1e1e;margin:0;">{$subject}</h1>
</td>
</tr>
<tr>
<td style="padding:8px 28px 28px;text-align:right;font-size:16px;line-height:1.8;color:#1e1e1e;">
{$bodyHtml}
</td>
</tr>
</table>
<p style="max-width:560px;margin:16px auto 0;text-align:center;font-size:12px;line-height:1.6;color:#7c7878;">
אם לא ביקשתם את ההודעה הזו, אפשר להתעלם ממנה.
</p>
</main>
</body>
</html>
HTML;
    }
}
