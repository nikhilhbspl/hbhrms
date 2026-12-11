<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $filename ?? 'Experience Letter' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }

        *, *:before, *:after {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        html, body {
            margin: 0;
            padding: 0;
            width: 210mm;
            height: 297mm;
            background: #ffffff;
            font-family: 'Times New Roman', Times, 'Liberation Serif', serif;
            color: #1e293b;
            font-size: 11pt;
            line-height: 1.7;
            position: relative;
            overflow: hidden;
        }

        /* High-Resolution Document Header */
        .letterhead-header {
            position: absolute;
            top: 0;
            left: 0;
            width: 210mm;
            padding-left: 5px;
            padding-right: 5px;
            box-sizing: border-box;
            z-index: 1;
            pointer-events: none;
            display: block;
        }

        /* High-Resolution Document Footer Image */
        .letterhead-footer-image {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 210mm;
            z-index: 1;
            pointer-events: none;
            display: block;
        }

        /* Full page background fallback */
        .letterhead-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 210mm;
            height: 297mm;
            z-index: 1;
            pointer-events: none;
            object-fit: fill;
        }

        /* Document Footer with official address */
        .letterhead-footer {
            position: absolute;
            bottom: 8mm;
            left: 16mm;
            right: 16mm;
            z-index: 1;
        }

        .footer-divider-line {
            border-top: 1px solid #94a3b8;
            margin-bottom: 5px;
        }

        .footer-address-text {
            font-family: Arial, sans-serif;
            font-size: 8pt;
            color: #1e293b;
            letter-spacing: 0.1px;
            text-align: left;
            padding-left: 2px;
        }

        .content-container {
            position: relative;
            z-index: 2;
            padding: {{ !empty($footerImageBase64) ? '40mm 22mm 30mm 22mm' : (!empty($headerImageBase64) ? '38mm 22mm 24mm 22mm' : '50mm 26mm 32mm 26mm') }};
            width: 210mm;
            height: 297mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .letter-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            font-size: 10.5pt;
            color: #334155;
            margin-bottom: 24px;
            padding-bottom: 6px;
        }

        .letter-header strong {
            color: #0f172a;
        }

        .letter-title {
            text-align: center;
            font-size: 13.5pt;
            font-weight: 700;
            letter-spacing: 1px;
            color: #0f172a;
            margin-top: 8px;
            margin-bottom: 28px;
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        .letter-body {
            font-size: 11pt;
            line-height: 1.75;
            color: #1e293b;
        }

        .letter-body p {
            margin: 0 0 18px 0;
            text-align: justify;
            text-justify: inter-word;
        }

        .letter-body strong {
            color: #0f172a;
            font-weight: 700;
        }

        .signatory-section {
            margin-top: 34px;
            page-break-inside: avoid;
        }

        .company-for {
            font-weight: 700;
            font-size: 11pt;
            color: #0f172a;
            letter-spacing: 0.3px;
            margin-bottom: 8px;
        }

        .signature-box {
            min-height: 48px;
            display: flex;
            align-items: center;
            margin: 8px 0 6px 0;
        }

        .signature-img {
            max-height: 48px;
            max-width: 160px;
            object-fit: contain;
        }

        .digital-seal {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border: 1px dashed #0284c7;
            background: rgba(240, 249, 255, 0.7);
            border-radius: 4px;
            font-family: Arial, sans-serif;
            font-size: 8pt;
            color: #0369a1;
            letter-spacing: 0.2px;
        }

        .signatory-details {
            font-size: 10.5pt;
            line-height: 1.4;
            color: #1e293b;
        }

        .signatory-title {
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 2px;
        }

        .signatory-name {
            font-weight: 600;
            color: #1e293b;
        }

        .signatory-designation {
            color: #475569;
            font-size: 10pt;
        }

        .signatory-company {
            color: #64748b;
            font-size: 9.5pt;
        }
    </style>
</head>
<body>
    @if (!empty($headerImageBase64))
        <img src="{{ $headerImageBase64 }}" alt="Letterhead Header" class="letterhead-header">
    @elseif (!empty($letterheadBase64))
        <img src="{{ $letterheadBase64 }}" alt="Letterhead" class="letterhead-background">
    @endif

    <div class="content-container">
        <div>
            <!-- Letter Reference and Date -->
            <div class="letter-header">
                <div>
                    <strong>Ref No:</strong> {{ $refNumber }}
                </div>
                <div>
                    <strong>Date:</strong> {{ $issueDateFormatted }}
                </div>
            </div>

            <!-- Title -->
            <div class="letter-title">
                TO WHOMSOEVER IT MAY CONCERN
            </div>

            <!-- Body -->
            <div class="letter-body">
                <p>
                    This is to certify that <strong>{{ $salutation }} {{ $employeeFullName }}</strong> 
                    (Employee ID: <strong>{{ $employeeId }}</strong>) was employed with 
                    <strong>{{ $companyOfficialName }}</strong> as a <strong>{{ $designation }}</strong> 
                    in the <strong>{{ $department }}</strong> department 
                    from <strong>{{ $joiningDateFormatted }}</strong> to <strong>{{ $lastWorkingDateFormatted }}</strong>.
                </p>

                <p>
                    During their tenure of <strong>{{ $employmentDuration }}</strong> with the organization, 
                    they performed their assigned responsibilities and contributed to the organization's operations.
                </p>

                <p>
                    We appreciate their contribution and wish them success in all their future professional endeavors.
                </p>
            </div>

            <!-- Signatory Block -->
            <div class="signatory-section">
                <div class="company-for">
                    For {{ strtoupper($companyOfficialName) }}
                </div>

                <div class="signature-box">
                    @if (!empty($signatureImageBase64))
                        <div style="display: flex; align-items: flex-end; gap: 12px;">
                            <img src="{{ $signatureImageBase64 }}" alt="Signature" class="signature-img">
                            @if (!empty($includeDigitalSeal))
                                <div class="digital-seal" style="margin-bottom: 4px;">
                                    <span>✔</span>
                                    <span>Digitally Verified</span>
                                </div>
                            @endif
                        </div>
                    @elseif (!empty($includeDigitalSeal))
                        <div class="digital-seal">
                            <span>✔</span>
                            <span>Digitally Approved & Verified by Authorized HR Signatory</span>
                        </div>
                    @else
                        <div style="height: 38px;"></div>
                    @endif
                </div>

                <div class="signatory-details">
                    <div class="signatory-title">Authorized Signatory</div>
                    <div class="signatory-name">{{ $signatoryName }}</div>
                    <div class="signatory-designation">{{ $signatoryDesignation }}</div>
                    <div class="signatory-company">{{ $companyOfficialName }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Official Company Footer (Graphic Letterhead or Text Address) -->
    @if (!empty($footerImageBase64))
        <img src="{{ $footerImageBase64 }}" alt="Letterhead Footer" class="letterhead-footer-image">
    @elseif (!empty($footerAddress))
        <div class="letterhead-footer">
            <div class="footer-divider-line"></div>
            <div class="footer-address-text">
                Address : {{ $footerAddress }}
            </div>
        </div>
    @endif
</body>
</html>
