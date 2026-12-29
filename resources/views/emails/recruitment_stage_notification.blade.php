<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $emailSubject }}</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #1e293b; margin: 0; padding: 24px;">
    <div style="max-width: 620px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;">
        <div style="background: linear-gradient(135deg, #1d4ed8, #0f172a); padding: 20px 24px; color: #ffffff;">
            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.85;">
                HighbrowHR • Pre-Onboarding Recruitment
            </div>
            <h1 style="margin: 6px 0 0; font-size: 20px; font-weight: 700;">{{ $headline }}</h1>
        </div>

        <div style="padding: 24px; font-size: 14px; line-height: 1.6;">
            <p style="margin-top: 0;">{{ $summaryMessage }}</p>

            <table style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 13px; background: #f8fafc; border-radius: 10px;">
                <tr>
                    <td style="padding: 8px 12px; font-weight: bold; color: #475569; width: 38%;">Candidate</td>
                    <td style="padding: 8px 12px; color: #0f172a;">{{ $candidate->candidate_name }} ({{ $candidate->candidate_code }})</td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; font-weight: bold; color: #475569;">Position</td>
                    <td style="padding: 8px 12px; color: #0f172a;">{{ $candidate->position_applied }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; font-weight: bold; color: #475569;">Department</td>
                    <td style="padding: 8px 12px; color: #0f172a;">{{ $candidate->department?->name ?? '—' }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; font-weight: bold; color: #475569;">Current Status</td>
                    <td style="padding: 8px 12px; color: #0f172a;">{{ $candidate->status_label }}</td>
                </tr>
                @foreach ($details as $label => $value)
                    @if ($value !== null && $value !== '')
                        <tr>
                            <td style="padding: 8px 12px; font-weight: bold; color: #475569;">{{ $label }}</td>
                            <td style="padding: 8px 12px; color: #0f172a;">{{ $value }}</td>
                        </tr>
                    @endif
                @endforeach
            </table>

            @if ($actionUrl)
                <div style="margin-top: 20px;">
                    <a href="{{ $actionUrl }}"
                       style="display: inline-block; padding: 10px 20px; background-color: #2563eb; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 13px;">
                        {{ $actionLabel }}
                    </a>
                </div>
            @endif
        </div>

        <div style="padding: 14px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 11px; color: #64748b;">
            Automated notification from HighbrowHR Pre-Onboarding Recruitment &amp; Interview Management.
        </div>
    </div>
</body>
</html>
