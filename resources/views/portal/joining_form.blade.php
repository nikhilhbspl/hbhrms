<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Employee Joining Form — {{ $company->name }}</title>
    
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
        .joining-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #ffffff;
            border-radius: 1.5rem 1.5rem 0 0;
            padding: 2.25rem 2rem;
            position: relative;
            overflow: hidden;
        }
        .company-pill {
            display: inline-block;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            padding: 0.35rem 0.85rem;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.25);
            margin-bottom: 0.75rem;
        }
        .form-card {
            border-radius: 1.5rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.01);
            background: #ffffff;
            overflow: hidden;
        }
        .section-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: #0f172a;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 0.75rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .required-star {
            color: #ef4444;
            font-weight: 700;
        }
        .form-label {
            font-size: 0.825rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 0.35rem;
        }
        .form-control, .form-select {
            font-size: 0.875rem;
            border-radius: 0.75rem;
            padding: 0.65rem 0.95rem;
            border: 1.5px solid #cbd5e1;
            transition: all 0.2s ease-in-out;
            background-color: #f8fafc;
        }
        .form-control:focus, .form-select:focus {
            background-color: #ffffff;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .upload-box {
            border: 2px dashed #cbd5e1;
            border-radius: 1rem;
            padding: 1.25rem;
            text-align: center;
            background-color: #f8fafc;
            transition: all 0.2s ease;
            position: relative;
        }
        .upload-box:hover {
            border-color: #2563eb;
            background-color: #f0f7ff;
        }
        .file-chosen-badge {
            font-size: 0.8rem;
            color: #047857;
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            padding: 0.35rem 0.75rem;
            border-radius: 0.5rem;
            display: inline-block;
            margin-top: 0.5rem;
            font-weight: 600;
        }
        .declaration-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            padding: 1.25rem;
            font-size: 0.825rem;
            line-height: 1.6;
            color: #475569;
        }
        .submit-btn {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            border: none;
            padding: 0.9rem 2rem;
            font-weight: 800;
            font-size: 1rem;
            border-radius: 0.85rem;
            letter-spacing: 0.01em;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(37, 99, 235, 0.4);
        }
    </style>
</head>
<body class="py-4 py-md-5">

<div class="container" style="max-width: 860px;">

    <!-- Top Logo / Breadcrumb -->
    <div class="d-flex align-items-center justify-content-between mb-3 px-2">
        <div class="d-flex align-items-center gap-2">
            <span class="fw-bold fs-6 text-secondary">Highbrow<span class="text-primary">HR</span></span>
            <span class="badge bg-light text-secondary border">Candidate Portal</span>
        </div>
        <div class="small text-muted">
            <span class="badge bg-success-subtle text-success border border-success-subtle">
                🔒 Secure 256-Bit Encrypted
            </span>
        </div>
    </div>

    <!-- MAIN FORM CONTAINER -->
    <div class="form-card mb-4">
        
        <!-- HEADER WITH DYNAMIC COMPANY NAME (Requirement 4) -->
        <div class="joining-header">
            <div class="company-pill">
                {{ str_contains(strtolower($company->name), 'saparito') ? '🏨 Hospitality Division' : '🏢 Corporate Operations' }}
            </div>
            
            <!-- AUTOMATIC COMPANY NAME AT TOP (Mandatory Requirement) -->
            <h1 class="h2 fw-extrabold mb-1 tracking-tight text-white">
                {{ $company->name }}
            </h1>
            <p class="mb-0 text-white-50 fs-6">
                Official Employee Joining Form & Document Verification
            </p>
            <div class="mt-3 pt-2 border-top border-white-subtle text-white-50 small">
                <span>Company is assigned via your unique invitation. All fields marked with (<span class="text-danger fw-bold">*</span>) are mandatory.</span>
            </div>
        </div>

        <div class="p-4 p-md-5">

            <!-- Server / Runtime Error Alert (Non-JS Fallback) -->
            @if (session('portal_error'))
                <div class="alert alert-danger rounded-4 border-danger-subtle mb-4 p-3" role="alert">
                    <div class="fw-bold small mb-1">Submission Could Not Be Completed</div>
                    <div class="small mb-0">{{ session('portal_error') }}</div>
                </div>
            @endif

            <!-- Validation Errors Alert -->
            @if ($errors->any())
                <div class="alert alert-danger rounded-4 border-danger-subtle mb-4 p-3" role="alert">
                    <div class="fw-bold small mb-1">Please review and fix the following required items:</div>
                    <ul class="mb-0 small ps-3">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Offline / Connectivity Banner -->
            <div id="portalOfflineBanner" class="alert alert-warning rounded-4 border-warning-subtle mb-4 p-3 d-none" role="status">
                <div class="fw-bold small">Internet Connection Lost</div>
                <div class="small mb-0">Your entered form data and uploaded documents are safely preserved. Reconnect to submit.</div>
            </div>

            <!-- Unified AJAX / Client Error Alert -->
            <div id="portalErrorAlert" class="alert alert-danger rounded-4 border-danger-subtle mb-4 p-3 d-none" role="alert" tabindex="-1">
                <div class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-2">
                    <div>
                        <div class="fw-bold small mb-1" id="portalErrorTitle">Unable to submit your joining form</div>
                        <div class="small" id="portalErrorSummary"></div>
                        <ul class="mb-0 mt-1 small ps-3 d-none" id="portalErrorList"></ul>
                    </div>
                    <button type="button" id="portalTopRetryBtn" class="btn btn-sm btn-danger fw-bold flex-shrink-0 d-none" onclick="retryPortalSubmission()">
                        ↻ Retry Submission
                    </button>
                </div>
            </div>

            @php
                $isSaparito = str_contains(strtolower($company->name), 'saparito');
                $tempDocs = $tempDocs ?? [];
                $existingAadhaar = $candidate->documents->firstWhere('document_type', 'aadhaar_card');
                $existingSignature = $candidate->documents->firstWhere('document_type', 'digital_signature');
                $existingPhoto = $candidate->documents->firstWhere('document_type', 'passport_photo') ?? (! empty($candidate->photo_path) ? true : null);
                $hasTempAadhaar = ! empty(old('temp_doc_tokens.aadhaar_card', $tempDocs['aadhaar_card']['temp_token'] ?? ''));
                $hasTempSignature = ! empty(old('temp_doc_tokens.digital_signature', $tempDocs['digital_signature']['temp_token'] ?? ''));
                $hasTempPhoto = ! empty(old('temp_doc_tokens.passport_photo', $tempDocs['passport_photo']['temp_token'] ?? ''));
            @endphp

            <form action="{{ route('portal.submit', ['token' => $token]) }}" 
                  method="POST" 
                  enctype="multipart/form-data" 
                  id="joiningForm"
                  novalidate>
                @csrf

                <!-- ========================================================================= -->
                <!-- SECTION A: EMPLOYEE & PERSONAL DETAILS (Requirement 4.A) -->
                <!-- 1. Designation *                                                         -->
                <!-- 2. Full Name *                                                           -->
                <!-- 3. Date of Birth *                                                       -->
                <!-- 4. Gender (Male / Female / Other) *                                      -->
                <!-- 5. Mobile Number *                                                       -->
                <!-- 6. Email ID *                                                            -->
                <!-- 7. Current Address *                                                     -->
                <!-- 8. Highest Education *                                                   -->
                <!-- 9. Aadhaar Number *                                                      -->
                <!-- ========================================================================= -->

                <div class="section-title">
                    <span>👤</span> Section A: Employee & Personal Details
                </div>

                <div class="row g-3 mb-4">
                    
                    <!-- 1. Role * (Master-based) -->
                    <div class="col-md-6">
                        <label for="role_id" class="form-label">
                            1. Role / Position <span class="required-star">*</span>
                        </label>
                        <select class="form-select @error('role_id') is-invalid @enderror" 
                                id="role_id" 
                                name="role_id" 
                                required>
                            <option value="">-- Select Role from Master --</option>
                            @if (isset($roles) && $roles->count() > 0)
                                @foreach ($roles as $r)
                                    <option value="{{ $r->id }}" 
                                            {{ (string)old('role_id', $candidate->role_id ?? $candidate->designation_id) === (string)$r->id || ($candidate->role_name === $r->name) ? 'selected' : '' }}>
                                        {{ $r->name }}
                                    </option>
                                @endforeach
                            @elseif (isset($designations) && $designations->count() > 0)
                                @foreach ($designations as $desig)
                                    <option value="{{ $desig->id }}" 
                                            {{ (string)old('role_id', $candidate->role_id ?? $candidate->designation_id) === (string)$desig->id || ($candidate->role_name === ($desig->name ?? $desig->title)) ? 'selected' : '' }}>
                                        {{ $desig->name ?? $desig->title }}
                                    </option>
                                @endforeach
                            @elseif ($candidate->role_id)
                                <option value="{{ $candidate->role_id }}" selected>{{ $candidate->role_name }}</option>
                            @endif
                        </select>
                        <input type="hidden" name="role" id="role" value="{{ old('role', $candidate->role_name) }}">
                        <input type="hidden" name="designation" id="designation" value="{{ old('designation', $candidate->role_name) }}">
                        @error('role_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Department (Master-based) -->
                    <div class="col-md-6">
                        <label for="department_id" class="form-label">
                            Department <span class="text-muted small">(Optional)</span>
                        </label>
                        <select class="form-select @error('department_id') is-invalid @enderror" 
                                id="department_id" 
                                name="department_id">
                            <option value="">-- Select Department from Master --</option>
                            @if (isset($departments))
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ (string)old('department_id', $candidate->department_id) === (string)$dept->id ? 'selected' : '' }}>
                                        {{ $dept->name }} {{ $dept->code ? "({$dept->code})" : '' }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        @error('department_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 2. Full Name * -->
                    <div class="col-md-6">
                        <label for="full_name" class="form-label">
                            2. Full Name (As per Aadhaar Card) <span class="required-star">*</span>
                        </label>
                        <input type="text" 
                               class="form-control @error('full_name') is-invalid @enderror" 
                               id="full_name" 
                               name="full_name" 
                               required 
                               placeholder="Enter your full legal name"
                               value="{{ old('full_name', $candidate->full_name !== 'Unnamed Candidate' ? $candidate->full_name : '') }}">
                        @error('full_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 3. Date of Birth * -->
                    <div class="col-md-6">
                        <label for="date_of_birth" class="form-label">
                            3. Date of Birth <span class="required-star">*</span>
                        </label>
                        <input type="date" 
                               class="form-control @error('date_of_birth') is-invalid @enderror" 
                               id="date_of_birth" 
                               name="date_of_birth" 
                               required 
                               max="{{ date('Y-m-d', strtotime('-18 years')) }}"
                               value="{{ old('date_of_birth', $candidate->date_of_birth ? $candidate->date_of_birth->format('Y-m-d') : '') }}">
                        @error('date_of_birth')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 4. Gender * -->
                    <div class="col-md-6">
                        <label class="form-label d-block">
                            4. Gender <span class="required-star">*</span>
                        </label>
                        <div class="d-flex align-items-center gap-3 pt-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="genderMale" value="Male" 
                                       {{ old('gender', $candidate->gender) === 'Male' ? 'checked' : '' }} required>
                                <label class="form-check-label small fw-semibold" for="genderMale">Male</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="genderFemale" value="Female" 
                                       {{ old('gender', $candidate->gender) === 'Female' ? 'checked' : '' }} required>
                                <label class="form-check-label small fw-semibold" for="genderFemale">Female</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="genderOther" value="Other" 
                                       {{ old('gender', $candidate->gender) === 'Other' ? 'checked' : '' }} required>
                                <label class="form-check-label small fw-semibold" for="genderOther">Other</label>
                            </div>
                        </div>
                        @error('gender')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 5. Mobile Number * -->
                    <div class="col-md-6">
                        <label for="mobile" class="form-label">
                            5. Mobile Number <span class="required-star">*</span>
                        </label>
                        <input type="tel" 
                               class="form-control @error('mobile') is-invalid @enderror" 
                               id="mobile" 
                               name="mobile" 
                               required 
                               placeholder="e.g. +91 98765 43210"
                               value="{{ old('mobile', $candidate->mobile) }}">
                        @error('mobile')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Alternate Contact Number -->
                    <div class="col-md-6">
                        <label for="alternate_contact_number" class="form-label">
                            Alternate Contact Number <span class="text-muted small">(Optional)</span>
                        </label>
                        <input type="tel" 
                               class="form-control @error('alternate_contact_number') is-invalid @enderror" 
                               id="alternate_contact_number" 
                               name="alternate_contact_number" 
                               placeholder="e.g. +91 98765 01234"
                               value="{{ old('alternate_contact_number', $candidate->alternate_contact_number) }}">
                        @error('alternate_contact_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 6. Email ID * -->
                    <div class="col-md-6">
                        <label for="email" class="form-label">
                            6. Email ID <span class="required-star">*</span>
                        </label>
                        <input type="email" 
                               class="form-control @error('email') is-invalid @enderror" 
                               id="email" 
                               name="email" 
                               required 
                               placeholder="e.g. name@example.com"
                               value="{{ old('email', $candidate->email) }}">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 8. Highest Education * -->
                    <div class="col-md-6">
                        <label for="highest_education" class="form-label">
                            8. Highest Education <span class="required-star">*</span>
                        </label>
                        <select class="form-select @error('highest_education') is-invalid @enderror" 
                                id="highest_education" 
                                name="highest_education" 
                                required>
                            <option value="" disabled {{ old('highest_education', $candidate->highest_education) ? '' : 'selected' }}>Select Highest Qualification</option>
                            @php
                                $educationOptions = [
                                    "10th Standard / Matriculation",
                                    "12th Standard / Higher Secondary",
                                    "Diploma",
                                    "Bachelor's Degree (B.Sc / B.A / B.Com / BBA / BHM)",
                                    "Bachelor of Technology / Engineering (B.Tech / B.E)",
                                    "Master's Degree (M.Sc / M.A / M.Com / MBA)",
                                    "Master of Technology (M.Tech / M.E)",
                                    "Doctorate / Ph.D.",
                                    "Other Professional Qualification"
                                ];
                            @endphp
                            @foreach ($educationOptions as $opt)
                                <option value="{{ $opt }}" {{ old('highest_education', $candidate->highest_education) === $opt ? 'selected' : '' }}>
                                    {{ $opt }}
                                </option>
                            @endforeach
                        </select>
                        @error('highest_education')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- 9. Aadhaar Number * -->
                    <div class="col-md-6">
                        <label for="aadhaar_number" class="form-label">
                            9. Aadhaar Number (12 Digits) <span class="required-star">*</span>
                        </label>
                        <input type="text" 
                               class="form-control font-monospace @error('aadhaar_number') is-invalid @enderror" 
                               id="aadhaar_number" 
                               name="aadhaar_number" 
                               required 
                               maxlength="16"
                               placeholder="1234 5678 9012"
                               value="{{ old('aadhaar_number', $candidate->aadhaar_number ? $candidate->masked_aadhaar : '') }}">
                        <div class="form-text small">Must be a valid 12-digit Indian national identity number.</div>
                        @error('aadhaar_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- PAN Number (Optional) -->
                    <div class="col-md-6">
                        <label for="pan_number" class="form-label">
                            PAN Card Number <span class="text-muted small">(Optional)</span>
                        </label>
                        <input type="text" 
                               class="form-control font-monospace text-uppercase @error('pan_number') is-invalid @enderror" 
                               id="pan_number" 
                               name="pan_number" 
                               maxlength="10"
                               placeholder="ABCDE1234F"
                               value="{{ old('pan_number', $candidate->pan_number) }}">
                        @error('pan_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Company (Auto-filled & Locked) -->
                    <div class="col-md-6">
                        <label class="form-label text-muted">Selected Company (Auto-Assigned)</label>
                        <input type="text" readonly class="form-control bg-light fw-bold text-primary" 
                               value="{{ $company->name }}">
                    </div>

                    <!-- 7. Current Address * -->
                    <div class="col-12">
                        <label for="current_address" class="form-label">
                            7. Current Residential Address <span class="required-star">*</span>
                        </label>
                        <textarea class="form-control @error('current_address') is-invalid @enderror" 
                                  id="current_address" 
                                  name="current_address" 
                                  rows="3" 
                                  required 
                                  placeholder="House/Flat No, Street, Landmark, City, State, PIN Code">{{ old('current_address', $candidate->current_address) }}</textarea>
                        @error('current_address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Permanent Address * -->
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label for="permanent_address" class="form-label mb-0">
                                Permanent Address <span class="required-star">* Mandatory</span>
                            </label>
                            <div class="form-check small">
                                <input class="form-check-input" type="checkbox" id="sameAsCurrentAddress" onchange="copyAddress(this.checked)">
                                <label class="form-check-label text-muted" for="sameAsCurrentAddress">
                                    Same as Current Address
                                </label>
                            </div>
                        </div>
                        <textarea class="form-control @error('permanent_address') is-invalid @enderror" 
                                  id="permanent_address" 
                                  name="permanent_address" 
                                  rows="3" 
                                  required 
                                  placeholder="Permanent House/Flat No, Street, Landmark, City, State, PIN Code">{{ old('permanent_address', $candidate->permanent_address) }}</textarea>
                        @error('permanent_address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                </div>

                <!-- ========================================================================= -->
                <!-- SECTION B: REFERENCE DETAILS                                              -->
                <!-- ========================================================================= -->
                <div class="section-title mt-5">
                    <span>👥</span> Section B: Reference Details
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-12">
                        <label for="reference_2_name" class="form-label">
                            Reference Name
                        </label>
                        <input type="text" 
                               class="form-control @error('reference_2_name') is-invalid @enderror" 
                               id="reference_2_name" 
                               name="reference_2_name" 
                               placeholder="Enter full name of Reference"
                               value="{{ old('reference_2_name', $candidate->reference_2_name) }}">
                        <div class="form-text small">Professional or personal character reference for verification.</div>
                        @error('reference_2_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                @if ($isSaparito)
                    <!-- ========================================================================= -->
                    <!-- SECTION C: MEDICAL DETAILS (SAPARITO HOSPITALITY SERVICES ONLY)            -->
                    <!-- ========================================================================= -->
                    <div class="section-title mt-5">
                        <span>🩺</span> Section C: Medical Details
                    </div>
                    <div class="alert alert-warning border-warning-subtle small mb-3">
                        <strong>Mandatory Medical Disclosure:</strong> In compliance with hospitality industry health & safety standards for <strong>SAPARITO HOSPITALITY SERVICES</strong>, all onboarding employees must disclose medical information, chronic conditions, or declare medical fitness.
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-12">
                            <label for="medical_details" class="form-label">
                                Medical Details & Fitness Declaration <span class="required-star">* Mandatory for SAPARITO</span>
                            </label>
                            <textarea class="form-control @error('medical_details') is-invalid @enderror" 
                                      id="medical_details" 
                                      name="medical_details" 
                                      rows="3" 
                                      required 
                                      placeholder="List any known allergies, chronic health conditions, dietary restrictions, or enter 'Fit to Work / None'">{{ old('medical_details', $candidate->medical_details) }}</textarea>
                            @error('medical_details')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                @endif

                <!-- ========================================================================= -->
                <!-- SECTION D: NOMINEE DETAILS                                                -->
                <!-- ========================================================================= -->
                <div class="section-title mt-5">
                    <span>🤝</span> Section D: Nominee Details
                </div>
                <p class="text-muted small mb-3">
                    Please provide nominee details for company records, statutory benefits, and emergency contact.
                </p>

                <div class="row g-3 mb-4">
                    <!-- Nominee Name -->
                    <div class="col-md-6">
                        <label for="nominee_name" class="form-label">
                            Nominee Full Name
                        </label>
                        <input type="text" 
                               class="form-control @error('nominee_name') is-invalid @enderror" 
                               id="nominee_name" 
                               name="nominee_name" 
                               placeholder="e.g. Suman Sharma"
                               value="{{ old('nominee_name', $candidate->nominee_name) }}">
                        @error('nominee_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Relationship with Employee -->
                    <div class="col-md-6">
                        <label for="nominee_relationship" class="form-label">
                            Relationship with Employee
                        </label>
                        <select class="form-select @error('nominee_relationship') is-invalid @enderror" 
                                id="nominee_relationship" 
                                name="nominee_relationship">
                            <option value="" disabled {{ old('nominee_relationship', $candidate->nominee_relationship) ? '' : 'selected' }}>Select Relationship</option>
                            @php
                                $relationships = ['Spouse', 'Father', 'Mother', 'Son', 'Daughter', 'Brother', 'Sister', 'Guardian', 'Other'];
                            @endphp
                            @foreach ($relationships as $rel)
                                <option value="{{ $rel }}" {{ old('nominee_relationship', $candidate->nominee_relationship) === $rel ? 'selected' : '' }}>
                                    {{ $rel }}
                                </option>
                            @endforeach
                        </select>
                        @error('nominee_relationship')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Nominee Contact Number -->
                    <div class="col-md-6">
                        <label for="nominee_contact_number" class="form-label">
                            Nominee Contact Number
                        </label>
                        <input type="tel" 
                               class="form-control @error('nominee_contact_number') is-invalid @enderror" 
                               id="nominee_contact_number" 
                               name="nominee_contact_number" 
                               placeholder="e.g. +91 98765 00000"
                               value="{{ old('nominee_contact_number', $candidate->nominee_contact_number) }}">
                        @error('nominee_contact_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Nominee Address -->
                    <div class="col-md-6">
                        <label for="nominee_address" class="form-label">
                            Nominee Residential Address
                        </label>
                        <textarea class="form-control @error('nominee_address') is-invalid @enderror" 
                                  id="nominee_address" 
                                  name="nominee_address" 
                                  rows="2" 
                                  placeholder="Permanent or residential address of nominee">{{ old('nominee_address', $candidate->nominee_address) }}</textarea>
                        @error('nominee_address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- ========================================================================= -->
                <!-- SECTION E: MANDATORY & OPTIONAL DOCUMENT UPLOADS                          -->
                <!-- ========================================================================= -->
                <div class="section-title mt-5">
                    <span>📄</span> Section E: Mandatory & Document Uploads
                </div>
                <p class="text-muted small mb-4">
                    Please upload clear scanned copies or legible photographs. Supported formats: <strong>PDF, JPG, JPEG, PNG</strong> (Max file size: 5 MB each).
                </p>

                <div class="row g-4 mb-4">

                    <!-- 1. Aadhaar Card (MANDATORY *) -->
                    <div class="col-md-6">
                        <div class="upload-box border-primary-subtle bg-primary-subtle/10" id="box_aadhaar_card">
                            <label for="aadhaar_card" class="form-label fw-bold d-block mb-1">
                                Aadhaar Card (Front & Back) <span class="required-star">* Mandatory</span>
                            </label>
                            <p class="text-muted small mb-2">Upload in PDF, JPG, JPEG, or PNG format</p>
                            
                            <input type="hidden" name="temp_doc_tokens[aadhaar_card]" id="temp_token_aadhaar_card" value="{{ old('temp_doc_tokens.aadhaar_card', $tempDocs['aadhaar_card']['temp_token'] ?? '') }}">
                            <input type="file" 
                                   class="form-control @error('aadhaar_card') is-invalid @enderror" 
                                   id="aadhaar_card" 
                                   name="aadhaar_card" 
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   data-doc-label="Aadhaar Card"
                                   data-doc-existing="{{ $existingAadhaar ? '1' : '0' }}"
                                   {{ ($existingAadhaar || $hasTempAadhaar) ? '' : 'required' }} 
                                   onchange="handlePortalFileSelect(this, 'aadhaar_card')">
                            
                            @if ($existingAadhaar)
                                <div class="file-chosen-badge text-success mt-2">✓ File on record: {{ $existingAadhaar->file_name }}</div>
                            @endif
                            <div id="status_aadhaar_card" class="mt-2 small {{ ! empty($tempDocs['aadhaar_card']) ? '' : 'd-none' }}">
                                @if (! empty($tempDocs['aadhaar_card']))
                                    <div class="file-chosen-badge d-inline-flex align-items-center gap-2">
                                        <span>✓ Uploaded: {{ $tempDocs['aadhaar_card']['file_name'] }} ({{ $tempDocs['aadhaar_card']['file_size_formatted'] }})</span>
                                        <button type="button" class="btn-close btn-close-sm" aria-label="Remove" onclick="removePortalTempDoc('aadhaar_card')"></button>
                                    </div>
                                @endif
                            </div>
                            <div id="error_aadhaar_card" class="text-danger small mt-2 fw-semibold {{ $errors->has('aadhaar_card') ? '' : 'd-none' }}">
                                @error('aadhaar_card'){{ $message }}@enderror
                            </div>
                        </div>
                    </div>

                    <!-- 2. Digital Signature (MANDATORY *) -->
                    <div class="col-md-6">
                        <div class="upload-box border-primary-subtle bg-primary-subtle/10" id="box_digital_signature">
                            <label for="digital_signature" class="form-label fw-bold d-block mb-1">
                                Digital Signature <span class="required-star">* Mandatory</span>
                            </label>
                            <p class="text-muted small mb-2">Signed document or signature image (PDF, JPG, JPEG, or PNG)</p>
                            
                            <input type="hidden" name="temp_doc_tokens[digital_signature]" id="temp_token_digital_signature" value="{{ old('temp_doc_tokens.digital_signature', $tempDocs['digital_signature']['temp_token'] ?? '') }}">
                            <input type="file" 
                                   class="form-control @error('digital_signature') is-invalid @enderror" 
                                   id="digital_signature" 
                                   name="digital_signature" 
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   data-doc-label="Digital Signature"
                                   data-doc-existing="{{ $existingSignature ? '1' : '0' }}"
                                   {{ ($existingSignature || $hasTempSignature) ? '' : 'required' }} 
                                   onchange="handlePortalFileSelect(this, 'digital_signature')">
                            
                            @if ($existingSignature)
                                <div class="file-chosen-badge text-success mt-2">✓ File on record: {{ $existingSignature->file_name }}</div>
                            @endif
                            <div id="status_digital_signature" class="mt-2 small {{ ! empty($tempDocs['digital_signature']) ? '' : 'd-none' }}">
                                @if (! empty($tempDocs['digital_signature']))
                                    <div class="file-chosen-badge d-inline-flex align-items-center gap-2">
                                        <span>✓ Uploaded: {{ $tempDocs['digital_signature']['file_name'] }} ({{ $tempDocs['digital_signature']['file_size_formatted'] }})</span>
                                        <button type="button" class="btn-close btn-close-sm" aria-label="Remove" onclick="removePortalTempDoc('digital_signature')"></button>
                                    </div>
                                @endif
                            </div>
                            <div id="error_digital_signature" class="text-danger small mt-2 fw-semibold {{ $errors->has('digital_signature') ? '' : 'd-none' }}">
                                @error('digital_signature'){{ $message }}@enderror
                            </div>
                        </div>
                    </div>

                    <!-- 3. Passport Size Photograph (MANDATORY *) -->
                    <div class="col-md-6">
                        <div class="upload-box border-primary-subtle bg-primary-subtle/10" id="box_passport_photo">
                            <label for="passport_photo" class="form-label fw-bold d-block mb-1">
                                Passport Size Photograph <span class="required-star">* Mandatory</span>
                            </label>
                            <p class="text-muted small mb-2">Formal colour photograph (JPG, JPEG, or PNG only)</p>
                            
                            <input type="hidden" name="temp_doc_tokens[passport_photo]" id="temp_token_passport_photo" value="{{ old('temp_doc_tokens.passport_photo', $tempDocs['passport_photo']['temp_token'] ?? '') }}">
                            <input type="file" 
                                   class="form-control @error('passport_photo') is-invalid @enderror" 
                                   id="passport_photo" 
                                   name="passport_photo" 
                                   accept=".jpg,.jpeg,.png"
                                   data-doc-label="Passport Size Photograph"
                                   data-doc-existing="{{ $existingPhoto ? '1' : '0' }}"
                                   {{ ($existingPhoto || $hasTempPhoto) ? '' : 'required' }} 
                                   onchange="handlePortalFileSelect(this, 'passport_photo')">
                            
                            @if ($existingPhoto)
                                <div class="file-chosen-badge text-success mt-2">✓ Photograph on record</div>
                            @endif
                            <div id="status_passport_photo" class="mt-2 small {{ ! empty($tempDocs['passport_photo']) ? '' : 'd-none' }}">
                                @if (! empty($tempDocs['passport_photo']))
                                    <div class="file-chosen-badge d-inline-flex align-items-center gap-2">
                                        <span>✓ Uploaded: {{ $tempDocs['passport_photo']['file_name'] }} ({{ $tempDocs['passport_photo']['file_size_formatted'] }})</span>
                                        <button type="button" class="btn-close btn-close-sm" aria-label="Remove" onclick="removePortalTempDoc('passport_photo')"></button>
                                    </div>
                                @endif
                            </div>
                            <div id="error_passport_photo" class="text-danger small mt-2 fw-semibold {{ $errors->has('passport_photo') ? '' : 'd-none' }}">
                                @error('passport_photo'){{ $message }}@enderror
                            </div>
                        </div>
                    </div>

                    <!-- 4. PAN Card (OPTIONAL) -->
                    <div class="col-md-6">
                        <div class="upload-box" id="box_pan_card">
                            <label for="pan_card" class="form-label fw-bold d-block mb-1">
                                PAN Card Copy <span class="text-muted small">(Optional)</span>
                            </label>
                            <p class="text-muted small mb-2">Upload in PDF, JPG, JPEG, or PNG format</p>
                            
                            <input type="hidden" name="temp_doc_tokens[pan_card]" id="temp_token_pan_card" value="{{ old('temp_doc_tokens.pan_card', $tempDocs['pan_card']['temp_token'] ?? '') }}">
                            <input type="file" 
                                   class="form-control @error('pan_card') is-invalid @enderror" 
                                   id="pan_card" 
                                   name="pan_card" 
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   data-doc-label="PAN Card Copy"
                                   onchange="handlePortalFileSelect(this, 'pan_card')">
                            
                            <div id="status_pan_card" class="mt-2 small {{ ! empty($tempDocs['pan_card']) ? '' : 'd-none' }}">
                                @if (! empty($tempDocs['pan_card']))
                                    <div class="file-chosen-badge d-inline-flex align-items-center gap-2">
                                        <span>✓ Uploaded: {{ $tempDocs['pan_card']['file_name'] }} ({{ $tempDocs['pan_card']['file_size_formatted'] }})</span>
                                        <button type="button" class="btn-close btn-close-sm" aria-label="Remove" onclick="removePortalTempDoc('pan_card')"></button>
                                    </div>
                                @endif
                            </div>
                            <div id="error_pan_card" class="text-danger small mt-2 fw-semibold {{ $errors->has('pan_card') ? '' : 'd-none' }}">
                                @error('pan_card'){{ $message }}@enderror
                            </div>
                        </div>
                    </div>

                    <!-- 5. Bank Passbook (OPTIONAL) -->
                    <div class="col-md-6">
                        <div class="upload-box" id="box_bank_passbook">
                            <label for="bank_passbook" class="form-label fw-bold d-block mb-1">
                                Bank Passbook (Front Page) <span class="text-muted small">(Optional)</span>
                            </label>
                            <p class="text-muted small mb-2">Showing Account Number & IFSC Code</p>
                            
                            <input type="hidden" name="temp_doc_tokens[bank_passbook]" id="temp_token_bank_passbook" value="{{ old('temp_doc_tokens.bank_passbook', $tempDocs['bank_passbook']['temp_token'] ?? '') }}">
                            <input type="file" 
                                   class="form-control @error('bank_passbook') is-invalid @enderror" 
                                   id="bank_passbook" 
                                   name="bank_passbook" 
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   data-doc-label="Bank Passbook Copy"
                                   onchange="handlePortalFileSelect(this, 'bank_passbook')">
                            
                            <div id="status_bank_passbook" class="mt-2 small {{ ! empty($tempDocs['bank_passbook']) ? '' : 'd-none' }}">
                                @if (! empty($tempDocs['bank_passbook']))
                                    <div class="file-chosen-badge d-inline-flex align-items-center gap-2">
                                        <span>✓ Uploaded: {{ $tempDocs['bank_passbook']['file_name'] }} ({{ $tempDocs['bank_passbook']['file_size_formatted'] }})</span>
                                        <button type="button" class="btn-close btn-close-sm" aria-label="Remove" onclick="removePortalTempDoc('bank_passbook')"></button>
                                    </div>
                                @endif
                            </div>
                            <div id="error_bank_passbook" class="text-danger small mt-2 fw-semibold {{ $errors->has('bank_passbook') ? '' : 'd-none' }}">
                                @error('bank_passbook'){{ $message }}@enderror
                            </div>
                        </div>
                    </div>

                    <!-- 6. Cancelled Cheque (OPTIONAL) -->
                    <div class="col-md-6">
                        <div class="upload-box" id="box_cancelled_cheque">
                            <label for="cancelled_cheque" class="form-label fw-bold d-block mb-1">
                                Cancelled Cheque <span class="text-muted small">(Optional)</span>
                            </label>
                            <p class="text-muted small mb-2">Cancelled cheque showing account name</p>
                            
                            <input type="hidden" name="temp_doc_tokens[cancelled_cheque]" id="temp_token_cancelled_cheque" value="{{ old('temp_doc_tokens.cancelled_cheque', $tempDocs['cancelled_cheque']['temp_token'] ?? '') }}">
                            <input type="file" 
                                   class="form-control @error('cancelled_cheque') is-invalid @enderror" 
                                   id="cancelled_cheque" 
                                   name="cancelled_cheque" 
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   data-doc-label="Cancelled Cheque"
                                   onchange="handlePortalFileSelect(this, 'cancelled_cheque')">
                            
                            <div id="status_cancelled_cheque" class="mt-2 small {{ ! empty($tempDocs['cancelled_cheque']) ? '' : 'd-none' }}">
                                @if (! empty($tempDocs['cancelled_cheque']))
                                    <div class="file-chosen-badge d-inline-flex align-items-center gap-2">
                                        <span>✓ Uploaded: {{ $tempDocs['cancelled_cheque']['file_name'] }} ({{ $tempDocs['cancelled_cheque']['file_size_formatted'] }})</span>
                                        <button type="button" class="btn-close btn-close-sm" aria-label="Remove" onclick="removePortalTempDoc('cancelled_cheque')"></button>
                                    </div>
                                @endif
                            </div>
                            <div id="error_cancelled_cheque" class="text-danger small mt-2 fw-semibold {{ $errors->has('cancelled_cheque') ? '' : 'd-none' }}">
                                @error('cancelled_cheque'){{ $message }}@enderror
                            </div>
                        </div>
                    </div>

                </div>

                <!-- PREVIOUS WORK EXPERIENCE & SALARY SLIPS (Requirement 4.B) -->
                <div class="p-3 p-md-4 rounded-4 bg-light border mb-4">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="experienceToggle" 
                               name="has_work_experience" value="1" 
                               {{ old('has_work_experience', $candidate->has_work_experience) ? 'checked' : '' }}
                               onchange="toggleExperienceSection(this.checked)">
                        <label class="form-check-label fw-bold small text-dark" for="experienceToggle">
                            I have previous work experience
                        </label>
                    </div>

                    <div id="salarySlipContainer" class="{{ old('has_work_experience', $candidate->has_work_experience) ? '' : 'd-none' }}">
                        <label for="salary_slips" class="form-label fw-bold">
                            Last 3 Months' Salary Slips from Previous Company (PDF) <span class="text-muted small">(Optional)</span>
                        </label>
                        <p class="text-muted small mb-2">Consolidate salary slips of the latest 3 months into a single PDF file (Max 5 MB).</p>
                        
                        <input type="hidden" name="temp_doc_tokens[salary_slips]" id="temp_token_salary_slips" value="{{ old('temp_doc_tokens.salary_slips', $tempDocs['salary_slips']['temp_token'] ?? '') }}">
                        <input type="file" 
                               class="form-control @error('salary_slips') is-invalid @enderror" 
                               id="salary_slips" 
                               name="salary_slips" 
                               accept=".pdf"
                               data-doc-label="Salary Slips"
                               onchange="handlePortalFileSelect(this, 'salary_slips')">
                        
                        <div id="status_salary_slips" class="mt-2 small {{ ! empty($tempDocs['salary_slips']) ? '' : 'd-none' }}">
                            @if (! empty($tempDocs['salary_slips']))
                                <div class="file-chosen-badge d-inline-flex align-items-center gap-2">
                                    <span>✓ Uploaded: {{ $tempDocs['salary_slips']['file_name'] }} ({{ $tempDocs['salary_slips']['file_size_formatted'] }})</span>
                                    <button type="button" class="btn-close btn-close-sm" aria-label="Remove" onclick="removePortalTempDoc('salary_slips')"></button>
                                </div>
                            @endif
                        </div>
                        <div id="error_salary_slips" class="text-danger small mt-2 fw-semibold {{ $errors->has('salary_slips') ? '' : 'd-none' }}">
                            @error('salary_slips'){{ $message }}@enderror
                        </div>
                    </div>
                </div>

                <!-- ========================================================================= -->
                <!-- SECTION C: TERMS & CONDITIONS / EMPLOYEE DECLARATION (Requirement 4.C)     -->
                <!-- ========================================================================= -->

                <div class="section-title mt-5">
                    <span>📜</span> Section C: Employee Declaration & Terms
                </div>

                <div class="declaration-box mb-4">
                    <p class="fw-bold text-dark mb-2">Employee Undertaking & Declaration:</p>
                    <ol class="mb-0 ps-3">
                        <li class="mb-1">
                            I hereby confirm and solemnly declare that all information furnished by me in this Employee Joining Form for <strong>{{ $company->name }}</strong> is complete, true, and authentic.
                        </li>
                        <li class="mb-1">
                            I understand and accept that any willful misrepresentation, falsification, or suppression of material facts will lead to immediate cancellation of my appointment and termination of employment without prior notice.
                        </li>
                        <li class="mb-1">
                            I authorize <strong>{{ $company->name }}</strong> and its authorized HR representatives to verify my credentials, educational background, past employment records, and identification documents with the appropriate authorities.
                        </li>
                        <li>
                            I agree to abide by all the rules, workplace guidelines, policies, and code of conduct of the company during the course of my employment.
                        </li>
                    </ol>
                </div>

                <!-- Mandatory Acceptance Checkbox -->
                <div class="form-check mb-4 p-3 rounded-3 border bg-light">
                    <input class="form-check-input ms-0 me-2 @error('declaration_accepted') is-invalid @enderror" 
                           type="checkbox" 
                           value="1" 
                           id="declaration_accepted" 
                           name="declaration_accepted" 
                           required>
                    <label class="form-check-label fw-bold text-dark small" for="declaration_accepted">
                        I have read, understood, and accept the Employee Declaration and Terms & Conditions. <span class="required-star">*</span>
                    </label>
                    @error('declaration_accepted')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Bottom Retry / Error Notice -->
                <div id="portalBottomRetryBar" class="alert alert-danger rounded-4 border-danger-subtle mb-3 p-3 d-none" role="alert">
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
                        <div class="small fw-semibold" id="portalBottomErrorText"></div>
                        <button type="button" id="portalBottomRetryBtn" class="btn btn-sm btn-danger fw-bold flex-shrink-0" onclick="retryPortalSubmission()">
                            ↻ Retry Submission
                        </button>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="text-center pt-2">
                    <button type="submit" id="portalSubmitBtn" class="btn btn-primary submit-btn text-white w-100 py-3 shadow d-flex align-items-center justify-content-center gap-2">
                        <span id="portalSubmitSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                        <span id="portalSubmitBtnText">🔒 Submit Employee Joining Form</span>
                    </button>
                    <div class="small text-muted mt-2" id="portalSubmitHelpText">
                        Once submitted, your information and documents will be sent to HR for review.
                    </div>
                </div>

            </form>

        </div>

    </div>

    <!-- Footer -->
    <div class="text-center small text-muted">
        <span>© {{ date('Y') }} {{ $company->name }} • Powered by HighbrowHR Candidate Onboarding System</span>
    </div>

</div>

<!-- Resilient Portal Submission, Per-Document Pre-Upload & Data Preservation -->
<script>
    const PORTAL_CONFIG = {
        tempUploadUrl: @json(route('portal.temp_upload', ['token' => $token])),
        tempRemoveUrl: @json(route('portal.temp_remove', ['token' => $token])),
        csrfRefreshUrl: @json(route('portal.csrf_refresh', ['token' => $token])),
        draftKey: @json('onboarding_draft_' . hash('sha256', (string) $token)),
        hasServerErrors: @json($errors->any() || session()->has('portal_error')),
        docRules: {
            aadhaar_card: { label: 'Aadhaar Card', required: true, exts: ['pdf', 'jpg', 'jpeg', 'png'] },
            digital_signature: { label: 'Digital Signature', required: true, exts: ['pdf', 'jpg', 'jpeg', 'png'] },
            passport_photo: { label: 'Passport Size Photograph', required: true, exts: ['jpg', 'jpeg', 'png'] },
            pan_card: { label: 'PAN Card Copy', required: false, exts: ['pdf', 'jpg', 'jpeg', 'png'] },
            bank_passbook: { label: 'Bank Passbook Copy', required: false, exts: ['pdf', 'jpg', 'jpeg', 'png'] },
            cancelled_cheque: { label: 'Cancelled Cheque', required: false, exts: ['pdf', 'jpg', 'jpeg', 'png'] },
            salary_slips: { label: 'Salary Slips', required: false, exts: ['pdf'] }
        }
    };

    const portalState = {
        isSubmitting: false,
        activeUploads: new Set(),
        uploadedMeta: {}
    };

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content');
        }
        const hidden = document.querySelector('#joiningForm input[name="_token"]');
        return hidden ? hidden.value : '';
    }

    function setCsrfToken(token) {
        if (!token) return;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', token);
        const hidden = document.querySelector('#joiningForm input[name="_token"]');
        if (hidden) hidden.value = token;
    }

    async function refreshPortalCsrfToken() {
        const resp = await fetch(PORTAL_CONFIG.csrfRefreshUrl, {
            method: 'GET',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });
        if (!resp.ok) {
            throw new Error('CSRF_REFRESH_FAILED');
        }
        const data = await resp.json();
        if (data && data.csrf_token) {
            setCsrfToken(data.csrf_token);
            return data.csrf_token;
        }
        throw new Error('CSRF_TOKEN_MISSING');
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = String(text ?? '');
        return div.innerHTML;
    }

    function showDocStatus(docType, htmlContent) {
        const statusEl = document.getElementById('status_' + docType);
        if (!statusEl) return;
        if (htmlContent) {
            statusEl.innerHTML = htmlContent;
            statusEl.classList.remove('d-none');
        } else {
            statusEl.innerHTML = '';
            statusEl.classList.add('d-none');
        }
    }

    function showDocError(docType, message) {
        const errorEl = document.getElementById('error_' + docType);
        const inputEl = document.getElementById(docType);
        if (errorEl) {
            if (message) {
                errorEl.textContent = message;
                errorEl.classList.remove('d-none');
                if (inputEl) inputEl.classList.add('is-invalid');
            } else {
                errorEl.textContent = '';
                errorEl.classList.add('d-none');
                if (inputEl) inputEl.classList.remove('is-invalid');
            }
        }
    }

    async function verifyLocalFileReadable(file) {
        try {
            const slice = file.slice(0, Math.min(16, file.size || 1));
            await slice.arrayBuffer();
            return true;
        } catch (_) {
            return false;
        }
    }

    async function handlePortalFileSelect(input, docType) {
        const rules = PORTAL_CONFIG.docRules[docType];
        const label = rules ? rules.label : docType;
        showDocError(docType, '');

        if (!input.files || !input.files[0]) {
            return;
        }

        const file = input.files[0];
        const ext = (file.name.split('.').pop() || '').toLowerCase();

        if (rules && !rules.exts.includes(ext)) {
            input.value = '';
            showDocError(docType, `${label}: Unsupported format (.${ext || 'unknown'}). Allowed: ${rules.exts.join(', ').toUpperCase()}.`);
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            input.value = '';
            showDocError(docType, `${label}: File exceeds the 5 MB size limit. Please choose a smaller file.`);
            return;
        }

        const readable = await verifyLocalFileReadable(file);
        if (!readable) {
            input.value = '';
            showDocError(docType, `${label}: The selected file could not be accessed (it may have been moved, deleted, or stored offline). Please save a local copy and select it again.`);
            return;
        }

        await uploadSinglePortalDocument(docType, file, input);
    }

    async function uploadSinglePortalDocument(docType, file, input, retriedAfterCsrf = false) {
        const rules = PORTAL_CONFIG.docRules[docType];
        const label = rules ? rules.label : docType;
        const tokenInput = document.getElementById('temp_token_' + docType);
        const previousToken = tokenInput ? tokenInput.value : '';

        portalState.activeUploads.add(docType);
        showDocError(docType, '');
        showDocStatus(docType, `
            <div class="d-inline-flex align-items-center gap-2 text-primary fw-semibold mt-1">
                <span class="spinner-border spinner-border-sm" role="status"></span>
                <span>Uploading ${escapeHtml(label)}...</span>
            </div>
        `);

        const formData = new FormData();
        formData.append('document_type', docType);
        formData.append('file', file);
        if (previousToken) {
            formData.append('previous_temp_token', previousToken);
        }

        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 35000);

        try {
            const response = await fetch(PORTAL_CONFIG.tempUploadUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken()
                },
                body: formData,
                credentials: 'same-origin',
                signal: controller.signal
            });

            if (response.status === 419 && !retriedAfterCsrf) {
                clearTimeout(timeoutId);
                await refreshPortalCsrfToken();
                return await uploadSinglePortalDocument(docType, file, input, true);
            }

            let data = null;
            try {
                data = await response.json();
            } catch (_) {
                data = null;
            }

            if (!response.ok || !data || !data.success) {
                const msg = (data && data.message)
                    ? data.message
                    : (response.status === 413
                        ? `${label}: File is too large for the server. Please upload a file under 5 MB.`
                        : `${label}: Upload failed due to a temporary server issue. Please try selecting the file again.`);

                showDocStatus(docType, '');
                showDocError(docType, msg);
                // Clear dangling file input reference so submit cannot fail with ERR_FILE_NOT_FOUND
                if (input) input.value = '';
                return;
            }

            if (tokenInput) {
                tokenInput.value = data.temp_token;
            }
            portalState.uploadedMeta[docType] = {
                file_name: data.file_name,
                file_size_formatted: data.file_size_formatted,
                temp_token: data.temp_token
            };

            // Clear raw file handle now that server holds the validated file safely
            if (input) {
                input.value = '';
                input.required = false;
            }

            showDocStatus(docType, `
                <div class="file-chosen-badge d-inline-flex align-items-center gap-2">
                    <span>✓ Uploaded: ${escapeHtml(data.file_name)} (${escapeHtml(data.file_size_formatted)})</span>
                    <button type="button" class="btn-close btn-close-sm" aria-label="Remove" onclick="removePortalTempDoc('${docType}')"></button>
                </div>
            `);
            savePortalDraft();
        } catch (err) {
            showDocStatus(docType, '');
            const reason = err && err.name === 'AbortError'
                ? `${label}: Upload timed out due to a slow connection. Please try again.`
                : `${label}: Network connection error during upload. Please verify your internet and try again.`;
            showDocError(docType, reason);
            if (input) input.value = '';
        } finally {
            clearTimeout(timeoutId);
            portalState.activeUploads.delete(docType);
        }
    }

    async function removePortalTempDoc(docType) {
        const tokenInput = document.getElementById('temp_token_' + docType);
        const inputEl = document.getElementById(docType);
        const currentToken = tokenInput ? tokenInput.value : '';

        if (tokenInput) tokenInput.value = '';
        delete portalState.uploadedMeta[docType];
        showDocStatus(docType, '');
        showDocError(docType, '');

        const rules = PORTAL_CONFIG.docRules[docType];
        const hasExisting = inputEl && inputEl.dataset.docExisting === '1';
        if (inputEl && rules && rules.required && !hasExisting) {
            inputEl.required = true;
        }
        savePortalDraft();

        if (currentToken) {
            try {
                await fetch(PORTAL_CONFIG.tempRemoveUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': getCsrfToken()
                    },
                    body: JSON.stringify({ document_type: docType, temp_token: currentToken }),
                    credentials: 'same-origin'
                });
            } catch (_) {
                // Non-critical cleanup failure
            }
        }
    }

    function savePortalDraft() {
        const form = document.getElementById('joiningForm');
        if (!form) return;

        try {
            const payload = { fields: {}, uploadedMeta: portalState.uploadedMeta };
            const elements = form.querySelectorAll('input, select, textarea');
            elements.forEach((el) => {
                if (!el.name || el.type === 'file' || el.name === '_token') return;
                if (el.type === 'radio') {
                    if (el.checked) payload.fields[el.name] = el.value;
                } else if (el.type === 'checkbox') {
                    payload.fields[el.name] = el.checked ? (el.value || '1') : '';
                } else {
                    payload.fields[el.name] = el.value;
                }
            });
            sessionStorage.setItem(PORTAL_CONFIG.draftKey, JSON.stringify(payload));
        } catch (_) {
            // Ignore quota errors
        }
    }

    function restorePortalDraft() {
        const form = document.getElementById('joiningForm');
        if (!form || PORTAL_CONFIG.hasServerErrors) return;

        try {
            const raw = sessionStorage.getItem(PORTAL_CONFIG.draftKey);
            if (!raw) return;
            const parsed = JSON.parse(raw);
            if (!parsed || !parsed.fields) return;

            Object.entries(parsed.fields).forEach(([name, value]) => {
                if (name.startsWith('temp_doc_tokens[') && value) {
                    const match = name.match(/^temp_doc_tokens\[([^\]]+)\]$/);
                    const hiddenEl = form.querySelector(`[name="${CSS.escape(name)}"]`);
                    if (hiddenEl && !hiddenEl.value) {
                        hiddenEl.value = value;
                    }
                    if (match && parsed.uploadedMeta && parsed.uploadedMeta[match[1]]) {
                        const docType = match[1];
                        const meta = parsed.uploadedMeta[docType];
                        portalState.uploadedMeta[docType] = meta;
                        showDocStatus(docType, `
                            <div class="file-chosen-badge d-inline-flex align-items-center gap-2">
                                <span>✓ Uploaded: ${escapeHtml(meta.file_name)} (${escapeHtml(meta.file_size_formatted)})</span>
                                <button type="button" class="btn-close btn-close-sm" aria-label="Remove" onclick="removePortalTempDoc('${docType}')"></button>
                            </div>
                        `);
                    }
                    return;
                }

                const matching = form.querySelectorAll(`[name="${CSS.escape(name)}"]`);
                matching.forEach((el) => {
                    if (el.type === 'radio') {
                        if (el.value === value && !form.querySelector(`[name="${CSS.escape(name)}"]:checked`)) {
                            el.checked = true;
                        }
                    } else if (el.type === 'checkbox') {
                        el.checked = Boolean(value);
                    } else if (!el.value && value) {
                        el.value = value;
                    }
                });
            });

            const expToggle = document.getElementById('experienceToggle');
            if (expToggle) {
                toggleExperienceSection(expToggle.checked);
            }
        } catch (_) {
            // Ignore invalid draft JSON
        }
    }

    function clearGlobalPortalErrors() {
        const topAlert = document.getElementById('portalErrorAlert');
        const bottomBar = document.getElementById('portalBottomRetryBar');
        const listEl = document.getElementById('portalErrorList');
        const topRetry = document.getElementById('portalTopRetryBtn');

        if (topAlert) topAlert.classList.add('d-none');
        if (bottomBar) bottomBar.classList.add('d-none');
        if (listEl) {
            listEl.innerHTML = '';
            listEl.classList.add('d-none');
        }
        if (topRetry) topRetry.classList.add('d-none');

        document.querySelectorAll('#joiningForm .is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        Object.keys(PORTAL_CONFIG.docRules).forEach((docType) => showDocError(docType, ''));
    }

    function showGlobalPortalError(title, summary, errorItems = [], retryable = false) {
        const topAlert = document.getElementById('portalErrorAlert');
        const titleEl = document.getElementById('portalErrorTitle');
        const summaryEl = document.getElementById('portalErrorSummary');
        const listEl = document.getElementById('portalErrorList');
        const topRetry = document.getElementById('portalTopRetryBtn');
        const bottomBar = document.getElementById('portalBottomRetryBar');
        const bottomText = document.getElementById('portalBottomErrorText');

        if (titleEl) titleEl.textContent = title;
        if (summaryEl) summaryEl.textContent = summary;

        if (listEl) {
            listEl.innerHTML = '';
            if (errorItems.length > 0) {
                errorItems.forEach((item) => {
                    const li = document.createElement('li');
                    li.textContent = item;
                    listEl.appendChild(li);
                });
                listEl.classList.remove('d-none');
            } else {
                listEl.classList.add('d-none');
            }
        }

        if (topRetry) {
            topRetry.classList.toggle('d-none', !retryable);
        }
        if (topAlert) {
            topAlert.classList.remove('d-none');
            topAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        if (bottomBar && bottomText) {
            if (retryable) {
                bottomText.textContent = summary;
                bottomBar.classList.remove('d-none');
            } else {
                bottomBar.classList.add('d-none');
            }
        }
    }

    function setSubmittingState(submitting) {
        portalState.isSubmitting = submitting;
        const submitBtn = document.getElementById('portalSubmitBtn');
        const spinner = document.getElementById('portalSubmitSpinner');
        const btnText = document.getElementById('portalSubmitBtnText');
        const topRetry = document.getElementById('portalTopRetryBtn');
        const bottomRetry = document.getElementById('portalBottomRetryBtn');

        if (submitBtn) submitBtn.disabled = submitting;
        if (topRetry) topRetry.disabled = submitting;
        if (bottomRetry) bottomRetry.disabled = submitting;
        if (spinner) spinner.classList.toggle('d-none', !submitting);
        if (btnText) {
            btnText.textContent = submitting
                ? 'Saving & Verifying Joining Form...'
                : '🔒 Submit Employee Joining Form';
        }
    }

    async function validatePortalFormBeforeSubmit() {
        const errors = [];
        let firstInvalidEl = null;

        const setFirstInvalid = (el) => {
            if (el) {
                el.classList.add('is-invalid');
                if (!firstInvalidEl) firstInvalidEl = el;
            }
        };

        if (portalState.activeUploads.size > 0) {
            errors.push('One or more documents are still uploading. Please wait a few seconds for uploads to finish.');
        }

        // Check mandatory text/select fields
        const form = document.getElementById('joiningForm');
        const requiredFields = form.querySelectorAll('input[required]:not([type="file"]):not([type="checkbox"]):not([type="radio"]), select[required], textarea[required]');
        requiredFields.forEach((field) => {
            if (!String(field.value || '').trim()) {
                const labelEl = form.querySelector(`label[for="${field.id}"]`);
                const fieldLabel = labelEl ? labelEl.textContent.replace('*', '').trim() : (field.name || 'Required field');
                errors.push(`${fieldLabel} is required.`);
                setFirstInvalid(field);
            }
        });

        // Check gender radio
        const selectedGender = form.querySelector('input[name="gender"]:checked');
        if (!selectedGender) {
            errors.push('Gender selection is required.');
            setFirstInvalid(document.getElementById('genderMale'));
        }

        // Check declaration
        const declaration = document.getElementById('declaration_accepted');
        if (declaration && !declaration.checked) {
            errors.push('You must accept the Employee Declaration & Terms to proceed.');
            setFirstInvalid(declaration);
        }

        // Check mandatory documents (existing, temp-uploaded, or raw file readable)
        for (const [docType, meta] of Object.entries(PORTAL_CONFIG.docRules)) {
            const fileInput = document.getElementById(docType);
            const tempToken = document.getElementById('temp_token_' + docType)?.value || '';
            const hasExisting = fileInput && fileInput.dataset.docExisting === '1';
            const hasRawFile = fileInput && fileInput.files && fileInput.files.length > 0;

            if (hasRawFile) {
                const readable = await verifyLocalFileReadable(fileInput.files[0]);
                if (!readable) {
                    fileInput.value = '';
                    const msg = `${meta.label}: The selected file could not be read from your device (it may have been moved or deleted). Please re-select the file.`;
                    showDocError(docType, msg);
                    errors.push(msg);
                    setFirstInvalid(fileInput);
                }
            }

            if (meta.required && !hasExisting && !tempToken && (!fileInput || !fileInput.files || fileInput.files.length === 0)) {
                const msg = `${meta.label} upload is mandatory.`;
                showDocError(docType, msg);
                errors.push(msg);
                setFirstInvalid(fileInput);
            }
        }

        if (errors.length > 0) {
            showGlobalPortalError(
                'Please review and fix the following before submitting:',
                'None of your entered details were cleared. Update the highlighted items and submit again.',
                errors,
                false
            );
            if (firstInvalidEl && typeof firstInvalidEl.focus === 'function') {
                firstInvalidEl.focus({ preventScroll: true });
            }
            return false;
        }

        return true;
    }

    async function submitPortalForm(retriedAfterCsrf = false) {
        if (portalState.isSubmitting && !retriedAfterCsrf) {
            return;
        }

        clearGlobalPortalErrors();
        savePortalDraft();

        const valid = await validatePortalFormBeforeSubmit();
        if (!valid) {
            setSubmittingState(false);
            return;
        }

        if (!navigator.onLine) {
            showGlobalPortalError(
                'No Internet Connection',
                'Your device appears to be offline. All your entered details and uploaded documents have been saved. Reconnect to the internet and click Retry Submission.',
                [],
                true
            );
            setSubmittingState(false);
            return;
        }

        setSubmittingState(true);

        const form = document.getElementById('joiningForm');
        const formData = new FormData(form);
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 60000);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken()
                },
                body: formData,
                credentials: 'same-origin',
                signal: controller.signal
            });

            if (response.status === 419 && !retriedAfterCsrf) {
                clearTimeout(timeoutId);
                try {
                    await refreshPortalCsrfToken();
                    return await submitPortalForm(true);
                } catch (_) {
                    showGlobalPortalError(
                        'Session Expired',
                        'Your session expired while filling out the form. All your entered details and uploaded documents have been preserved. Click Retry Submission to refresh and submit.',
                        [],
                        true
                    );
                    setSubmittingState(false);
                    return;
                }
            }

            let data = null;
            try {
                data = await response.json();
            } catch (_) {
                data = null;
            }

            if (response.ok && data && data.success) {
                try {
                    sessionStorage.removeItem(PORTAL_CONFIG.draftKey);
                } catch (_) {}
                window.location.assign(data.redirect_url || window.location.href);
                return;
            }

            if (response.status === 422 && data && data.errors) {
                const items = [];
                let firstField = null;

                Object.entries(data.errors).forEach(([field, msgs]) => {
                    const msgText = Array.isArray(msgs) ? msgs[0] : String(msgs);
                    items.push(msgText);

                    if (PORTAL_CONFIG.docRules[field]) {
                        showDocError(field, msgText);
                    }
                    const fieldEl = document.getElementById(field) || form.querySelector(`[name="${CSS.escape(field)}"]`);
                    if (fieldEl) {
                        fieldEl.classList.add('is-invalid');
                        if (!firstField) firstField = fieldEl;
                    }
                });

                showGlobalPortalError(
                    'Please review and fix the highlighted fields:',
                    'Your previously filled details and uploaded files remain intact.',
                    items,
                    false
                );
                if (firstField && typeof firstField.focus === 'function') {
                    firstField.focus({ preventScroll: true });
                }
                setSubmittingState(false);
                return;
            }

            if (response.status === 413) {
                showGlobalPortalError(
                    'Uploaded Files Too Large',
                    'The total size of the files sent exceeded the server limit. Please ensure each document is under 5 MB (uploaded documents are already saved individually).',
                    [],
                    true
                );
                setSubmittingState(false);
                return;
            }

            if (response.status === 404 || response.status === 410) {
                showGlobalPortalError(
                    'Invitation Link Expired or Invalid',
                    (data && data.message) ? data.message : 'Your onboarding invitation link is no longer valid. Please contact your HR team for a new link.',
                    [],
                    false
                );
                setSubmittingState(false);
                return;
            }

            showGlobalPortalError(
                'Temporary Server Issue',
                (data && data.message) ? data.message : 'We could not save your joining form right now due to a temporary server issue. All your entered details and uploaded documents are preserved. Please click Retry Submission.',
                [],
                true
            );
            setSubmittingState(false);
        } catch (err) {
            const msg = err && err.name === 'AbortError'
                ? 'The submission took too long to respond. Your form information and uploaded documents are safely preserved. Please click Retry Submission.'
                : 'A network interruption prevented us from reaching the server. Your form information and uploaded documents are safely preserved. Please check your connection and click Retry Submission.';

            showGlobalPortalError('Connection Error During Submission', msg, [], true);
            setSubmittingState(false);
        } finally {
            clearTimeout(timeoutId);
        }
    }

    function retryPortalSubmission() {
        submitPortalForm(false);
    }

    function copyAddress(checked) {
        const currentAddr = document.getElementById('current_address');
        const permanentAddr = document.getElementById('permanent_address');
        if (checked && currentAddr && permanentAddr) {
            permanentAddr.value = currentAddr.value;
            savePortalDraft();
        }
    }

    function toggleExperienceSection(checked) {
        const container = document.getElementById('salarySlipContainer');
        if (!container) return;
        if (checked) {
            container.classList.remove('d-none');
        } else {
            container.classList.add('d-none');
            removePortalTempDoc('salary_slips');
            const fileInput = document.getElementById('salary_slips');
            if (fileInput) fileInput.value = '';
        }
        savePortalDraft();
    }

    document.addEventListener('DOMContentLoaded', () => {
        restorePortalDraft();

        const form = document.getElementById('joiningForm');
        if (form) {
            form.addEventListener('input', savePortalDraft);
            form.addEventListener('change', savePortalDraft);
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                submitPortalForm(false);
            });
        }

        const offlineBanner = document.getElementById('portalOfflineBanner');
        const updateNetworkBanner = () => {
            if (!offlineBanner) return;
            offlineBanner.classList.toggle('d-none', navigator.onLine);
        };
        window.addEventListener('online', updateNetworkBanner);
        window.addEventListener('offline', updateNetworkBanner);
        updateNetworkBanner();
    });
</script>

</body>
</html>

