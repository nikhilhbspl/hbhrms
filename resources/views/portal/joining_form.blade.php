<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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

            @php
                $isSaparito = str_contains(strtolower($company->name), 'saparito');
                $existingAadhaar = $candidate->documents->firstWhere('document_type', 'aadhaar_card');
                $existingSignature = $candidate->documents->firstWhere('document_type', 'digital_signature');
                $existingPhoto = $candidate->documents->firstWhere('document_type', 'passport_photo') ?? (! empty($candidate->photo_path) ? true : null);
            @endphp

            <form action="{{ route('portal.submit', ['token' => $token]) }}" 
                  method="POST" 
                  enctype="multipart/form-data" 
                  id="joiningForm">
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
                        <div class="upload-box border-primary-subtle bg-primary-subtle/10">
                            <label for="aadhaar_card" class="form-label fw-bold d-block mb-1">
                                Aadhaar Card (Front & Back) <span class="required-star">* Mandatory</span>
                            </label>
                            <p class="text-muted small mb-2">Upload in PDF, JPG, JPEG, or PNG format</p>
                            
                            <input type="file" 
                                   class="form-control @error('aadhaar_card') is-invalid @enderror" 
                                   id="aadhaar_card" 
                                   name="aadhaar_card" 
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   {{ $existingAadhaar ? '' : 'required' }} 
                                   onchange="updateFileName(this, 'aadhaar_chosen')">
                            
                            @if ($existingAadhaar)
                                <div class="file-chosen-badge text-success mt-1">✓ File on record: {{ $existingAadhaar->file_name }}</div>
                            @endif
                            <div id="aadhaar_chosen" class="file-chosen-badge d-none"></div>
                            
                            @error('aadhaar_card')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- 2. Digital Signature (MANDATORY *) -->
                    <div class="col-md-6">
                        <div class="upload-box border-primary-subtle bg-primary-subtle/10">
                            <label for="digital_signature" class="form-label fw-bold d-block mb-1">
                                Digital Signature <span class="required-star">* Mandatory</span>
                            </label>
                            <p class="text-muted small mb-2">Signed document or signature image (PDF, JPG, JPEG, or PNG)</p>
                            
                            <input type="file" 
                                   class="form-control @error('digital_signature') is-invalid @enderror" 
                                   id="digital_signature" 
                                   name="digital_signature" 
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   {{ $existingSignature ? '' : 'required' }} 
                                   onchange="updateFileName(this, 'signature_chosen')">
                            
                            @if ($existingSignature)
                                <div class="file-chosen-badge text-success mt-1">✓ File on record: {{ $existingSignature->file_name }}</div>
                            @endif
                            <div id="signature_chosen" class="file-chosen-badge d-none"></div>
                            
                            @error('digital_signature')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- 3. Passport Size Photograph (MANDATORY *) -->
                    <div class="col-md-6">
                        <div class="upload-box border-primary-subtle bg-primary-subtle/10">
                            <label for="passport_photo" class="form-label fw-bold d-block mb-1">
                                Passport Size Photograph <span class="required-star">* Mandatory</span>
                            </label>
                            <p class="text-muted small mb-2">Formal colour photograph (JPG, JPEG, or PNG only)</p>
                            
                            <input type="file" 
                                   class="form-control @error('passport_photo') is-invalid @enderror" 
                                   id="passport_photo" 
                                   name="passport_photo" 
                                   accept=".jpg,.jpeg,.png"
                                   {{ $existingPhoto ? '' : 'required' }} 
                                   onchange="updateFileName(this, 'photo_chosen')">
                            
                            @if ($existingPhoto)
                                <div class="file-chosen-badge text-success mt-1">✓ Photograph on record</div>
                            @endif
                            <div id="photo_chosen" class="file-chosen-badge d-none"></div>
                            
                            @error('passport_photo')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- 4. PAN Card (OPTIONAL) -->
                    <div class="col-md-6">
                        <div class="upload-box">
                            <label for="pan_card" class="form-label fw-bold d-block mb-1">
                                PAN Card Copy <span class="text-muted small">(Optional)</span>
                            </label>
                            <p class="text-muted small mb-2">Upload in PDF, JPG, JPEG, or PNG format</p>
                            
                            <input type="file" 
                                   class="form-control @error('pan_card') is-invalid @enderror" 
                                   id="pan_card" 
                                   name="pan_card" 
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   onchange="updateFileName(this, 'pan_chosen')">
                            
                            <div id="pan_chosen" class="file-chosen-badge d-none"></div>

                            @error('pan_card')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- 5. Bank Passbook (OPTIONAL) -->
                    <div class="col-md-6">
                        <div class="upload-box">
                            <label for="bank_passbook" class="form-label fw-bold d-block mb-1">
                                Bank Passbook (Front Page) <span class="text-muted small">(Optional)</span>
                            </label>
                            <p class="text-muted small mb-2">Showing Account Number & IFSC Code</p>
                            
                            <input type="file" 
                                   class="form-control @error('bank_passbook') is-invalid @enderror" 
                                   id="bank_passbook" 
                                   name="bank_passbook" 
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   onchange="updateFileName(this, 'passbook_chosen')">
                            
                            <div id="passbook_chosen" class="file-chosen-badge d-none"></div>

                            @error('bank_passbook')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- 6. Cancelled Cheque (OPTIONAL) -->
                    <div class="col-md-6">
                        <div class="upload-box">
                            <label for="cancelled_cheque" class="form-label fw-bold d-block mb-1">
                                Cancelled Cheque <span class="text-muted small">(Optional)</span>
                            </label>
                            <p class="text-muted small mb-2">Cancelled cheque showing account name</p>
                            
                            <input type="file" 
                                   class="form-control @error('cancelled_cheque') is-invalid @enderror" 
                                   id="cancelled_cheque" 
                                   name="cancelled_cheque" 
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   onchange="updateFileName(this, 'cheque_chosen')">
                            
                            <div id="cheque_chosen" class="file-chosen-badge d-none"></div>

                            @error('cancelled_cheque')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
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
                        
                        <input type="file" 
                               class="form-control @error('salary_slips') is-invalid @enderror" 
                               id="salary_slips" 
                               name="salary_slips" 
                               accept=".pdf"
                               onchange="updateFileName(this, 'salary_chosen')">
                        
                        <div id="salary_chosen" class="file-chosen-badge d-none"></div>

                        @error('salary_slips')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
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

                <!-- Submit Button -->
                <div class="text-center pt-2">
                    <button type="submit" class="btn btn-primary submit-btn text-white w-100 py-3 shadow">
                        🔒 Submit Employee Joining Form
                    </button>
                    <div class="small text-muted mt-2">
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

<!-- JavaScript for Dynamic File Labeling & Experience Toggle -->
<script>
    function updateFileName(input, targetId) {
        const badge = document.getElementById(targetId);
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const sizeKb = (file.size / 1024).toFixed(1);
            badge.textContent = `✓ Selected: ${file.name} (${sizeKb} KB)`;
            badge.classList.remove('d-none');
        } else {
            badge.textContent = '';
            badge.classList.add('d-none');
        }
    }

    function copyAddress(checked) {
        const currentAddr = document.getElementById('current_address');
        const permanentAddr = document.getElementById('permanent_address');
        if (checked && currentAddr && permanentAddr) {
            permanentAddr.value = currentAddr.value;
        }
    }

    function toggleExperienceSection(checked) {
        const container = document.getElementById('salarySlipContainer');
        if (checked) {
            container.classList.remove('d-none');
        } else {
            container.classList.add('d-none');
            const fileInput = document.getElementById('salary_slips');
            if (fileInput) fileInput.value = '';
            const badge = document.getElementById('salary_chosen');
            if (badge) badge.classList.add('d-none');
        }
    }

    // Client-side validation check before submit
    document.getElementById('joiningForm').addEventListener('submit', function (e) {
        const aadhaarInput = document.getElementById('aadhaar_card');
        const signatureInput = document.getElementById('digital_signature');
        const photoInput = document.getElementById('passport_photo');
        const declaration = document.getElementById('declaration_accepted');
        
        if (!declaration.checked) {
            alert('Please check and accept the Employee Declaration before submitting.');
            e.preventDefault();
            declaration.focus();
            return false;
        }

        if (aadhaarInput && aadhaarInput.hasAttribute('required') && aadhaarInput.files.length === 0) {
            alert('Aadhaar Card upload is mandatory. Please attach your Aadhaar Card document.');
            e.preventDefault();
            aadhaarInput.focus();
            return false;
        }

        if (signatureInput && signatureInput.hasAttribute('required') && signatureInput.files.length === 0) {
            alert('Digital Signature upload is mandatory. Please attach your digital signature file.');
            e.preventDefault();
            signatureInput.focus();
            return false;
        }

        if (photoInput && photoInput.hasAttribute('required') && photoInput.files.length === 0) {
            alert('Passport Size Photograph upload is mandatory. Please attach your passport photo.');
            e.preventDefault();
            photoInput.focus();
            return false;
        }
    });
</script>

</body>
</html>

