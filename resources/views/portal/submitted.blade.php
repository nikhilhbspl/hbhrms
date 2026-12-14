<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Joining Form Submitted — {{ $company->name }}</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
        }
        .success-card {
            border-radius: 1.5rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
            background: #ffffff;
            overflow: hidden;
        }
        .header-bar {
            background: linear-gradient(135deg, #065f46 0%, #047857 100%);
            color: #ffffff;
            padding: 2rem;
            text-align: center;
        }
        .check-icon {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.25rem;
            margin: 0 auto 1rem;
            border: 2px solid rgba(255, 255, 255, 0.4);
        }
    </style>
</head>
<body class="py-4 py-md-5">

<div class="container" style="max-width: 680px;">

    <div class="success-card mb-4">
        
        <!-- Top Green Banner -->
        <div class="header-bar">
            <div class="check-icon">✓</div>
            <span class="badge bg-white text-success fw-bold text-uppercase px-3 py-1 mb-2">Form Submitted</span>
            <h1 class="h3 fw-bold mb-1">
                Joining Form Submitted Successfully!
            </h1>
            <p class="text-white-50 small mb-0">
                Onboarding formalities recorded for <strong>{{ $company->name }}</strong>
            </p>
        </div>

        <div class="p-4 p-md-5">

            <div class="alert alert-success d-flex align-items-center gap-3 rounded-4 border-success-subtle mb-4">
                <div class="fs-4">🎉</div>
                <div class="small">
                    <strong>Thank you, {{ $candidate->full_name }}!</strong> Your Employee Joining Form and mandatory documents have been securely submitted to the HR Manager.
                </div>
            </div>

            <!-- Submission Details Summary -->
            <h5 class="fw-bold fs-6 text-dark border-bottom pb-2 mb-3">Submission Record</h5>
            <div class="row g-2 small mb-4">
                <div class="col-sm-6 text-muted">Company Name:</div>
                <div class="col-sm-6 fw-bold text-dark text-sm-end">{{ $company->name }}</div>

                <div class="col-sm-6 text-muted">Candidate Name:</div>
                <div class="col-sm-6 fw-bold text-dark text-sm-end">{{ $candidate->full_name }}</div>

                <div class="col-sm-6 text-muted">Role:</div>
                <div class="col-sm-6 fw-bold text-dark text-sm-end">{{ $candidate->role_name }}</div>

                <div class="col-sm-6 text-muted">Mobile Number:</div>
                <div class="col-sm-6 fw-bold text-dark text-sm-end">{{ $candidate->mobile }}</div>

                <div class="col-sm-6 text-muted">Email ID:</div>
                <div class="col-sm-6 fw-bold text-dark text-sm-end">{{ $candidate->email }}</div>

                <div class="col-sm-6 text-muted">Submission Timestamp:</div>
                <div class="col-sm-6 fw-bold text-dark text-sm-end">
                    {{ $candidate->submitted_at ? $candidate->submitted_at->format('d F Y, h:i A') : date('d F Y, h:i A') }}
                </div>

                <div class="col-sm-6 text-muted">Onboarding Status:</div>
                <div class="col-sm-6 text-sm-end">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                        {{ $candidate->status_label }} (Under Review)
                    </span>
                </div>

                <div class="col-sm-6 text-muted">Aadhaar Card:</div>
                <div class="col-sm-6 fw-bold text-success text-sm-end">
                    ✓ Uploaded & Encrypted
                </div>
            </div>

            <!-- Duplicate Submission Prevention Notice (Requirement 5) -->
            <div class="p-3 rounded-4 bg-light border border-secondary-subtle small text-muted">
                <div class="fw-bold text-dark mb-1 d-flex align-items-center gap-1.5">
                    <span>🔒</span> Duplicate Submission Protection Active
                </div>
                <p class="mb-0 leading-relaxed">
                    This onboarding link has been locked to prevent duplicate submissions while the HR team reviews your details. If any information needs correction or if HR requests re-upload of a document, your HR Manager will reopen the form for you.
                </p>
            </div>

            <div class="mt-4 pt-3 border-top text-center text-muted small">
                <span>Need assistance? Contact HR at <strong class="text-dark">{{ $company->official_email ?? 'hr@highbrowhr.com' }}</strong></span>
            </div>

        </div>

    </div>

    <!-- Footer -->
    <div class="text-center small text-muted">
        <span>© {{ date('Y') }} {{ $company->name }} • HighbrowHR Multi-Company Onboarding</span>
    </div>

</div>

<script>
    try {
        sessionStorage.removeItem(@json('onboarding_draft_' . hash('sha256', (string) ($token ?? ''))));
    } catch (_) {
        // Ignore storage errors on restricted browsers
    }
</script>

</body>
</html>

