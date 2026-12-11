<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Employee Joining Form — {{ $employee->employee_code }} — {{ $employee->full_name }}</title>
    <style>
        @page {
            size: A4;
            margin: 12mm 15mm 15mm 15mm;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 0;
            font-size: 11px;
            line-height: 1.45;
            background: #ffffff;
        }
        .header-wrapper {
            margin-bottom: 12px;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 8px;
        }
        .header-image {
            width: 100%;
            max-height: 75px;
            object-fit: contain;
            display: block;
        }
        .form-title-bar {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 6px 12px;
            border-radius: 6px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .form-title {
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .emp-badge {
            font-size: 11px;
            font-weight: 700;
            background: #2563eb;
            color: #ffffff;
            padding: 3px 8px;
            border-radius: 4px;
            font-family: monospace;
        }
        .section-header {
            background: #1e3a8a;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 4px 8px;
            border-radius: 4px;
            margin-top: 10px;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        table.data-table th, table.data-table td {
            padding: 4px 6px;
            border: 1px solid #e2e8f0;
            font-size: 10px;
            vertical-align: top;
        }
        table.data-table th {
            background-color: #f8fafc;
            color: #475569;
            width: 25%;
            font-weight: 600;
            text-align: left;
        }
        table.data-table td {
            color: #0f172a;
            font-weight: 500;
        }
        .photo-box {
            width: 90px;
            height: 110px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            object-fit: cover;
            float: right;
            margin-left: 10px;
            margin-bottom: 5px;
        }
        .photo-placeholder {
            width: 90px;
            height: 110px;
            border: 1px dashed #94a3b8;
            border-radius: 4px;
            float: right;
            margin-left: 10px;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 9px;
            color: #94a3b8;
            text-align: center;
            box-sizing: border-box;
            padding: 10px;
        }
        .signature-box {
            max-height: 45px;
            max-width: 150px;
            object-fit: contain;
            display: block;
            margin-top: 4px;
        }
        .doc-tag {
            display: inline-block;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 9px;
            margin: 2px;
            color: #334155;
        }
        .declaration-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 8px;
            font-size: 9px;
            color: #475569;
            margin-top: 10px;
            line-height: 1.35;
        }
        .signatures-table {
            width: 100%;
            margin-top: 15px;
            border-collapse: collapse;
        }
        .signatures-table td {
            width: 50%;
            padding: 8px 12px;
            vertical-align: top;
            border: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>

    <!-- Header Logo / Letterhead -->
    <div class="header-wrapper">
        @if ($headerImageBase64)
            <img src="{{ $headerImageBase64 }}" class="header-image" alt="Header">
        @else
            <div style="font-size: 16px; font-weight: 800; color: #1e3a8a; text-transform: uppercase;">
                {{ $company->name ?? 'HighbrowHR' }}
            </div>
            <div style="font-size: 10px; color: #64748b;">
                Corporate Human Resources Management &bull; Employee Joining Record
            </div>
        @endif
    </div>

    <!-- Title Bar -->
    <div class="form-title-bar">
        <div>
            <span class="form-title">Employee Joining & Enrollment Form</span>
            <div style="font-size: 9px; color: #64748b; margin-top: 2px;">
                Entity: {{ $company->name }} &bull; Generated: {{ now()->format('d M Y, h:i A') }}
            </div>
        </div>
        <div>
            <span class="emp-badge">{{ $employee->employee_code }}</span>
        </div>
    </div>

    <!-- Section 1: Employment Overview -->
    <div class="section-header">1. Employment & Organizational Placement</div>
    <table class="data-table">
        <tr>
            <th>Employee Code</th>
            <td><strong>{{ $employee->employee_code }}</strong></td>
            <th>Employment Status</th>
            <td><span style="text-transform: capitalize;">{{ $employee->status_label }}</span></td>
        </tr>
        <tr>
            <th>Company / Tenant</th>
            <td>{{ $company->name }}</td>
            <th>Date of Joining</th>
            <td>{{ $employee->date_of_joining ? $employee->date_of_joining->format('d M Y') : '—' }}</td>
        </tr>
        <tr>
            <th>Department</th>
            <td>{{ $employee->department_name }}</td>
            <th>Role</th>
            <td><strong>{{ $employee->role_name }}</strong></td>
        </tr>
        <tr>
            <th>Employment Type</th>
            <td>{{ ucwords(str_replace('_', ' ', $employee->employment_type ?? 'Full Time')) }}</td>
            <th>Work Location</th>
            <td>{{ $employee->work_location ?? 'Headquarters' }}</td>
        </tr>
        <tr>
            <th>Official Email</th>
            <td>{{ $employee->official_email }}</td>
            <th>Annual CTC (INR)</th>
            <td>₹ {{ number_format((float) ($employee->ctc ?? 0), 2) }}</td>
        </tr>
    </table>

    <!-- Section 2: Personal Profile -->
    <div class="section-header">2. Personal Information</div>
    
    @if ($photoBase64)
        <img src="{{ $photoBase64 }}" class="photo-box" alt="Employee Photo">
    @else
        <div class="photo-placeholder">
            <span>Passport Photograph</span>
        </div>
    @endif

    <table class="data-table" style="width: calc(100% - 105px);">
        <tr>
            <th>Full Name</th>
            <td colspan="3"><strong>{{ $employee->full_name }}</strong></td>
        </tr>
        <tr>
            <th>Gender</th>
            <td>{{ $employee->gender ?? ($candidate->gender ?? '—') }}</td>
            <th>Date of Birth</th>
            <td>
                @php
                    $dob = $employee->date_of_birth ?? $candidate?->date_of_birth;
                @endphp
                {{ $dob ? \Carbon\Carbon::parse($dob)->format('d M Y') : '—' }}
            </td>
        </tr>
        <tr>
            <th>Mobile Number</th>
            <td>{{ $employee->mobile }}</td>
            <th>Alternate Contact</th>
            <td>{{ $employee->alternate_contact_number ?? ($candidate->alternate_contact_number ?? '—') }}</td>
        </tr>
        <tr>
            <th>Personal Email</th>
            <td>{{ $employee->personal_email ?? ($candidate->email ?? '—') }}</td>
            <th>Highest Education</th>
            <td>{{ $employee->highest_education ?? ($candidate->highest_education ?? '—') }}</td>
        </tr>
        <tr>
            <th>Prior Experience</th>
            <td>{{ ($employee->has_work_experience ?? $candidate?->has_work_experience) ? 'Experienced Professional' : 'Fresher / Entry Level' }}</td>
            <th>Reference 2 Contact</th>
            <td>{{ $employee->reference_2_name ?? ($candidate->reference_2_name ?? '—') }}</td>
        </tr>
    </table>

    <table class="data-table" style="clear: both; margin-top: 4px;">
        <tr>
            <th>Current Address</th>
            <td>{{ $employee->current_address ?? ($candidate->current_address ?? '—') }}</td>
        </tr>
        <tr>
            <th>Permanent Address</th>
            <td>{{ $employee->permanent_address ?? ($candidate->permanent_address ?? '—') }}</td>
        </tr>
    </table>

    <!-- Section 3: Statutory & Banking Details -->
    <div class="section-header">3. Statutory Identity & Banking Details</div>
    <table class="data-table">
        <tr>
            <th>Aadhaar Number</th>
            <td>{{ $employee->masked_aadhaar }}</td>
            <th>PAN Number</th>
            <td>{{ $employee->masked_pan }}</td>
        </tr>
        <tr>
            <th>Bank Account No.</th>
            <td>
                @if ($employee->bank_account_number)
                    {{ substr($employee->bank_account_number, 0, 4) }}****{{ substr($employee->bank_account_number, -4) }}
                @else
                    —
                @endif
            </td>
            <th>Bank IFSC Code</th>
            <td>{{ $employee->bank_ifsc_code ?? '—' }}</td>
        </tr>
    </table>

    <!-- Section 4: Emergency / Nominee & Medical Details -->
    <div class="section-header">4. Emergency Nominee & Medical Information</div>
    <table class="data-table">
        <tr>
            <th>Nominee Name</th>
            <td>{{ $employee->nominee_name ?? ($candidate->nominee_name ?? '—') }}</td>
            <th>Relationship</th>
            <td>{{ $employee->nominee_relationship ?? ($candidate->nominee_relationship ?? '—') }}</td>
        </tr>
        <tr>
            <th>Nominee Contact</th>
            <td>{{ $employee->nominee_contact_number ?? ($candidate->nominee_contact_number ?? '—') }}</td>
            <th>Nominee Address</th>
            <td>{{ $employee->nominee_address ?? ($candidate->nominee_address ?? '—') }}</td>
        </tr>
        @if ($employee->medical_details || ($candidate && $candidate->medical_details))
            <tr>
                <th>Medical Declaration</th>
                <td colspan="3">{{ $employee->medical_details ?? $candidate->medical_details }}</td>
            </tr>
        @endif
    </table>

    <!-- Section 5: Uploaded Documents Verification -->
    <div class="section-header">5. Verified Onboarding Documents Checklist</div>
    <div style="padding: 4px 0;">
        @if ($documents->isNotEmpty())
            @foreach ($documents as $doc)
                <span class="doc-tag">
                    &bull; {{ ucwords(str_replace('_', ' ', $doc->document_type)) }} 
                    <strong style="color: #047857;">({{ ucfirst($doc->status ?? 'uploaded') }})</strong>
                </span>
            @endforeach
        @else
            <span style="font-size: 10px; color: #94a3b8;">No physical documents attached to this profile.</span>
        @endif
    </div>

    <!-- Section 6: Employee Declaration -->
    <div class="declaration-box">
        <strong>Employee Declaration:</strong>
        I hereby solemnly affirm and declare that the statements made and information furnished by me in this Joining Form are true, complete, and accurate to the best of my knowledge and belief. I agree that in the event of any information being found false, misleading, or incorrect at any stage, my employment is liable to be terminated forthwith without any notice or compensation, in accordance with company rules.
    </div>

    <!-- Section 7: Signatures -->
    <table class="signatures-table">
        <tr>
            <td>
                <div style="font-size: 9px; font-weight: 700; color: #475569; text-transform: uppercase;">
                    Candidate / Employee Signature
                </div>
                <div style="min-height: 48px; margin-top: 6px;">
                    @if ($signatureBase64)
                        <img src="{{ $signatureBase64 }}" class="signature-box" alt="Digital Signature">
                    @else
                        <div style="font-size: 9px; color: #94a3b8; padding-top: 15px;">
                            (Electronically Authenticated via Joining Portal)
                        </div>
                    @endif
                </div>
                <div style="font-size: 9px; color: #334155; margin-top: 4px;">
                    Name: <strong>{{ $employee->full_name }}</strong><br>
                    Date: {{ $employee->date_of_joining ? $employee->date_of_joining->format('d M Y') : now()->format('d M Y') }}
                </div>
            </td>
            <td>
                <div style="font-size: 9px; font-weight: 700; color: #475569; text-transform: uppercase;">
                    Authorized HR Signatory
                </div>
                <div style="min-height: 48px; margin-top: 6px;">
                    <div style="font-size: 9px; color: #047857; font-weight: 700; padding-top: 15px;">
                        ✓ VERIFIED & APPROVED FOR ENROLLMENT
                    </div>
                </div>
                <div style="font-size: 9px; color: #334155; margin-top: 4px;">
                    Department: <strong>Human Resources Division</strong><br>
                    Company: <strong>{{ $company->name }}</strong>
                </div>
            </td>
        </tr>
    </table>

</body>
</html>

