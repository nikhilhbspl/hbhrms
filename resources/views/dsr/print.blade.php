<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>DSR Report — {{ $report->employee?->full_name }} ({{ $report->report_date->format('d-m-Y') }})</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            color: #1e293b;
            background: #fff;
            margin: 0;
            padding: 30px;
            font-size: 13px;
            line-height: 1.5;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .title { font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; }
        .subtitle { font-size: 12px; color: #64748b; margin-top: 4px; }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .badge-submitted { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .badge-draft { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 20px;
        }
        .meta-item .label { font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase; }
        .meta-item .value { font-size: 13px; font-weight: 700; color: #0f172a; margin-top: 2px; }
        .section-title {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #334155;
            margin: 18px 0 8px 0;
        }
        .text-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 12px;
            white-space: pre-wrap;
            font-size: 12px;
            color: #1e293b;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 12px;
        }
        th, td {
            border: 1px solid #e2e8f0;
            padding: 8px 10px;
            text-align: left;
        }
        th { background: #f1f5f9; font-weight: 700; color: #475569; text-transform: uppercase; font-size: 10px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .status-completed { color: #047857; font-weight: 700; }
        .status-in-progress { color: #b45309; font-weight: 700; }
        .status-blocked { color: #b91c1c; font-weight: 700; }
        .blocker-box {
            margin-top: 4px;
            padding: 6px 8px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 4px;
            color: #991b1b;
            font-size: 11px;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: #94a3b8;
        }
        .no-print {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        .btn {
            background: #2563eb;
            color: #fff;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: none;
            font-size: 12px;
        }
        @media print {
            .no-print { display: none; }
            body { padding: 10px; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button class="btn" onclick="window.print()">Print Report / Save as PDF</button>
        <button class="btn" style="background:#64748b;" onclick="window.close()">Close Window</button>
    </div>

    <div class="header">
        <div>
            <h1 class="title">Daily Status Report (DSR)</h1>
            <div class="subtitle">{{ $report->employee?->company?->name ?? 'HighbrowHR' }} &bull; Confidential Work Log</div>
        </div>
        <div>
            @if ($report->isSubmitted())
                <span class="badge badge-submitted">Status: Submitted (Locked)</span>
            @else
                <span class="badge badge-draft">Status: Draft</span>
            @endif
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-item">
            <div class="label">Employee Name</div>
            <div class="value">{{ $report->employee?->full_name }}</div>
            <div style="font-size:11px; color:#64748b; font-family:monospace;">{{ $report->employee?->employee_code }}</div>
        </div>
        <div class="meta-item">
            <div class="label">Department & Role</div>
            <div class="value">{{ $report->employee?->department?->name ?? '—' }}</div>
            <div style="font-size:11px; color:#64748b;">{{ $report->employee?->role_name ?? '—' }}</div>
        </div>
        <div class="meta-item">
            <div class="label">Reporting Manager</div>
            <div class="value">{{ $report->reportingManager?->name ?? 'None Assigned' }}</div>
        </div>
        <div class="meta-item">
            <div class="label">Report Date</div>
            <div class="value">{{ $report->report_date->format('d-m-Y (l)') }}</div>
            <div style="font-size:11px; color:#2563eb; font-weight:700;">Total: {{ number_format($report->total_hours, 2) }} hrs</div>
        </div>
    </div>

    <div class="section-title">1. Today's Work Description</div>
    <div class="text-box">{{ $report->overall_summary ?: 'No work description provided.' }}</div>

    <div class="section-title">2. Blockers / Issues</div>
    <div class="text-box">{{ $report->resolved_blockers ?: 'No blockers or issues reported.' }}</div>

    @if ($report->tasks->isNotEmpty())
    <div class="section-title">Task Breakdown ({{ $report->tasks->count() }} Tasks)</div>
    <table>
        <thead>
            <tr>
                <th style="width:30px;" class="text-center">#</th>
                <th>Task Title & Description</th>
                <th style="width:120px;">Project / Dept</th>
                <th style="width:100px;" class="text-center">Work Status</th>
                <th style="width:90px;" class="text-center">Timings</th>
                <th style="width:70px;" class="text-right">Hours</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report->tasks as $idx => $t)
                <tr>
                    <td class="text-center" style="color:#94a3b8; font-family:monospace;">{{ $idx + 1 }}</td>
                    <td>
                        <div style="font-weight:700;">{{ $t->task_title }}</div>
                        @if ($t->task_description)
                            <div style="color:#475569; font-size:11px; margin-top:2px;">{{ $t->task_description }}</div>
                        @endif
                        @if ($t->blocker_description)
                            <div class="blocker-box">
                                <strong>⚠️ Blocker / Issue:</strong> {{ $t->blocker_description }}
                            </div>
                        @endif
                    </td>
                    <td>{{ $t->project_name ?: '—' }}</td>
                    <td class="text-center">
                        <span class="status-{{ str_replace('_', '-', $t->work_status) }}">
                            {{ ucfirst(str_replace('_', ' ', $t->work_status)) }}
                        </span>
                    </td>
                    <td class="text-center" style="font-family:monospace; font-size:11px;">
                        {{ $t->start_time ?: '—' }} - {{ $t->end_time ?: '—' }}
                    </td>
                    <td class="text-right" style="font-weight:700;">
                        {{ number_format($t->hours_spent, 2) }}h
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="color:#94a3b8; padding:20px;">No tasks recorded.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background:#f8fafc; font-weight:700;">
                <td colspan="5" class="text-right" style="text-transform:uppercase; font-size:10px; color:#64748b;">Total Recorded Hours:</td>
                <td class="text-right" style="color:#1d4ed8; font-size:13px;">{{ number_format($report->total_hours, 2) }}h</td>
            </tr>
        </tfoot>
    </table>
    @endif

    <div class="section-title">3. Tomorrow's Plan</div>
    <div class="text-box">{{ $report->next_day_plan ?: 'No next-day plan specified.' }}</div>

    <div class="footer">
        <div>System Verified DSR &bull; HighbrowHR</div>
        <div>
            @if ($report->submitted_at)
                Submitted On: {{ $report->submitted_at->format('d-m-Y H:i:s') }}
            @else
                Draft Report (Unsubmitted)
            @endif
        </div>
    </div>

</body>
</html>
