<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Link Expired — {{ $company->name ?? 'HighbrowHR' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background-color: #f8fafc; color: #1e293b; }
        .expired-card { border-radius: 1.5rem; border: 1px solid #e2e8f0; background: #ffffff; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); }
    </style>
</head>
<body class="py-5">
<div class="container" style="max-width: 580px;">
    <div class="expired-card p-4 p-md-5 text-center">
        <div class="display-3 mb-3">⌛</div>
        <span class="badge bg-danger-subtle text-danger border border-danger-subtle text-uppercase px-3 py-1 mb-2">Invitation Expired</span>
        <h1 class="h4 fw-extrabold text-dark mt-2 mb-2">This Onboarding Link Has Expired</h1>
        <p class="text-muted small mb-4">
            For security purposes, onboarding links expire after 30 days. Please contact your HR Manager at <strong>{{ $company->name ?? 'the company' }}</strong> to request a new link.
        </p>
        <div class="p-3 bg-light rounded-3 text-muted small mb-3">
            Official Email: <strong class="text-dark">{{ $company->official_email ?? 'hr@highbrowhr.com' }}</strong>
        </div>
        <div class="text-muted small">
            © {{ date('Y') }} {{ $company->name ?? 'HighbrowHR' }}
        </div>
    </div>
</div>
</body>
</html>

