<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>SMTP Test Email</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #1e293b; margin: 0; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;">
        <div style="background: linear-gradient(135deg, #1d4ed8, #0f172a); padding: 20px 24px; color: #ffffff;">
            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.85;">
                HighbrowHR &bull; Tenant Email Configuration
            </div>
            <h1 style="margin: 6px 0 0; font-size: 20px; font-weight: 700;">SMTP Connection Verified</h1>
        </div>

        <div style="padding: 24px; font-size: 14px; line-height: 1.6;">
            <p style="margin-top: 0;">This is an automated test email confirming that SMTP delivery is working correctly for <strong>{{ $tenantName }}</strong>.</p>

            <table style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 13px; background: #f8fafc; border-radius: 10px;">
                <tr>
                    <td style="padding: 8px 12px; font-weight: bold; color: #475569; width: 38%;">Tenant</td>
                    <td style="padding: 8px 12px; color: #0f172a;">{{ $tenantName }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; font-weight: bold; color: #475569;">From Name</td>
                    <td style="padding: 8px 12px; color: #0f172a;">{{ $fromName }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; font-weight: bold; color: #475569;">From Address</td>
                    <td style="padding: 8px 12px; color: #0f172a;">{{ $fromAddress }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; font-weight: bold; color: #475569;">Tested At</td>
                    <td style="padding: 8px 12px; color: #0f172a;">{{ $testedAt->format('d M Y, h:i:s A') }}</td>
                </tr>
            </table>

            <p style="margin-bottom: 0; color: #475569; font-size: 13px;">All onboarding, recruitment, password reset, and operational emails for this tenant will use this sender configuration.</p>
        </div>
    </div>
</body>
</html>
