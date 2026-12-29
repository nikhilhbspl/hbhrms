<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Password Reset Request</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #1e293b; margin: 0; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;">
        <div style="background: linear-gradient(135deg, #1d4ed8, #0f172a); padding: 20px 24px; color: #ffffff;">
            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.85;">
                {{ $user->tenant?->name ?? 'HighbrowHR' }} &bull; Account Security
            </div>
            <h1 style="margin: 6px 0 0; font-size: 20px; font-weight: 700;">Password Reset Request</h1>
        </div>

        <div style="padding: 24px; font-size: 14px; line-height: 1.6;">
            <p style="margin-top: 0;">Hello {{ $user->name }},</p>
            <p>We received a request to reset your HighbrowHR portal password. Click the button below to choose a new password:</p>

            <div style="margin: 22px 0;">
                <a href="{{ $resetUrl }}"
                   style="display: inline-block; padding: 12px 22px; background-color: #2563eb; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 14px;">
                    Reset Password
                </a>
            </div>

            <p style="font-size: 13px; color: #475569;">This password reset link will expire in {{ $expireMinutes }} minutes. If you did not request a password reset, you can safely ignore this email.</p>
        </div>
    </div>
</body>
</html>
