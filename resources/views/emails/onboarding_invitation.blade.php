<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Employee Joining Form</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #1e293b; margin: 0; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;">
        <div style="background: linear-gradient(135deg, #1d4ed8, #0f172a); padding: 20px 24px; color: #ffffff;">
            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.85;">
                {{ $companyName }} &bull; Employee Onboarding
            </div>
            <h1 style="margin: 6px 0 0; font-size: 20px; font-weight: 700;">Welcome to {{ $companyName }}</h1>
        </div>

        <div style="padding: 24px; font-size: 14px; line-height: 1.6;">
            <p style="margin-top: 0;">Dear {{ $candidate->full_name }},</p>
            <p>As part of your onboarding formalities for the role of <strong>{{ $candidate->role_name }}</strong>, please complete your Employee Joining Form and upload the required documents using the secure link below:</p>

            <div style="margin: 22px 0;">
                <a href="{{ $onboardingUrl }}"
                   style="display: inline-block; padding: 12px 22px; background-color: #2563eb; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 14px;">
                    Open Employee Joining Form
                </a>
            </div>

            <p style="font-size: 12px; color: #64748b; word-break: break-all;">
                If the button does not open, copy this link into your browser:<br>
                {{ $onboardingUrl }}
            </p>
        </div>

        <div style="padding: 14px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 11px; color: #64748b;">
            Sent by HR Department &bull; {{ $companyName }}
        </div>
    </div>
</body>
</html>
