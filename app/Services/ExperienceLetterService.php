<?php

namespace App\Services;

use App\Models\Candidate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;

class ExperienceLetterService
{
    /**
     * Determine if candidate is eligible for an Experience Letter.
     */
    public function isEligible(Candidate $candidate): bool
    {
        return in_array($candidate->onboarding_status, ['approved', 'joined', 'converted'], true);
    }

    /**
     * Build the structured template data for the Experience Letter.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function getLetterData(Candidate $candidate, array $options = []): array
    {
        $company = $candidate->company;
        $companyName = $company?->name ?? 'SAPARITO HOSPITALITY SERVICES';
        $companyLower = strtolower($companyName);

        // Map company metadata and letterhead
        $footerAddress = null;
        $headerImageBase64 = null;
        $footerImageBase64 = null;

        if (str_contains($companyLower, 'saparito')) {
            $companyOfficialName = 'SAPARITO HOSPITALITY SERVICES PVT. LTD.';
            $letterheadFilename = 'saparito_letterhead.png';
            $refPrefix = 'SHS/EXP';
            $footerAddress = 'Shop 4, Hill Road, Bandra West, Mumbai, Maharashtra 400050';

            $headerPath = public_path('images/letterheads/saparito_header.png');
            if (file_exists($headerPath)) {
                $headerImageBase64 = 'data:image/png;base64,'.base64_encode((string) file_get_contents($headerPath));
            }
        } elseif (str_contains($companyLower, 'aripl')) {
            $companyOfficialName = 'ARIPL PVT. LTD.';
            $letterheadFilename = 'aripl_letterhead.png';
            $refPrefix = 'ARIPL/EXP';
            $footerAddress = 'Ganpati Chowk, C14, Gera Enclave, behind joshi wadewale, Viman Nagar, Pune, Maharashtra 411014';

            $headerPath = public_path('images/letterheads/aripl_header.png');
            if (file_exists($headerPath)) {
                $headerImageBase64 = 'data:image/png;base64,'.base64_encode((string) file_get_contents($headerPath));
            }

            $footerPath = public_path('images/letterheads/aripl_footer.png');
            if (file_exists($footerPath)) {
                $footerImageBase64 = 'data:image/png;base64,'.base64_encode((string) file_get_contents($footerPath));
            }
        } elseif (str_contains($companyLower, 'highbrow')) {
            $companyOfficialName = 'HIGHBROW TECHNOSOFT PRIVATE LIMITED';
            $letterheadFilename = 'hbts_letterhead.png';
            $refPrefix = 'HBTS/EXP';
            $footerAddress = 'Ganpati Chowk, C14, Gera Enclave, behind joshi wadewale, Viman Nagar, Pune, Maharashtra 411014';

            $headerPath = public_path('images/letterheads/hbts_header.png');
            if (file_exists($headerPath)) {
                $headerImageBase64 = 'data:image/png;base64,'.base64_encode((string) file_get_contents($headerPath));
            }
        } else {
            $companyOfficialName = strtoupper($companyName);
            $letterheadFilename = 'saparito_letterhead.png';
            $refPrefix = 'SHS/EXP';
            $footerAddress = 'Ganpati Chowk, C14, Gera Enclave, behind joshi wadewale, Viman Nagar, Pune, Maharashtra 411014';

            $headerPath = public_path('images/letterheads/saparito_header.png');
            if (file_exists($headerPath)) {
                $headerImageBase64 = 'data:image/png;base64,'.base64_encode((string) file_get_contents($headerPath));
            }
        }

        // Letterhead Base64 Data URI
        $letterheadPath = public_path("images/letterheads/{$letterheadFilename}");
        $letterheadBase64 = '';
        if (file_exists($letterheadPath)) {
            $letterheadBase64 = 'data:image/png;base64,'.base64_encode((string) file_get_contents($letterheadPath));
        }

        // Salutation
        $gender = strtolower((string) $candidate->gender);
        $salutation = match ($gender) {
            'male' => 'Mr.',
            'female' => 'Ms.',
            default => 'Mr./Ms.',
        };

        // Dates
        $rawJoining = $candidate->actual_joining_date ?? $candidate->tentative_joining_date ?? $candidate->created_at;
        $joiningDate = $rawJoining ? Carbon::parse($rawJoining) : Carbon::today();

        $rawLastWorking = $options['last_working_date'] ?? null;
        $lastWorkingDate = ! empty($rawLastWorking) ? Carbon::parse($rawLastWorking) : Carbon::today();

        $issueDate = Carbon::today();

        // Calculate tenure duration
        $duration = $this->calculateDuration($joiningDate, $lastWorkingDate);

        // Employee ID
        $employeeId = '#CAND-'.str_pad((string) $candidate->id, 4, '0', STR_PAD_LEFT);

        // Reference Number
        $refYear = $issueDate->format('Y');
        $defaultRefNumber = "{$refPrefix}/{$refYear}/".str_pad((string) $candidate->id, 4, '0', STR_PAD_LEFT);
        $refNumber = ! empty($options['ref_number']) ? (string) $options['ref_number'] : $defaultRefNumber;

        // Signatory Details
        $defaultSignatoryName = Auth::user()?->name ?? 'Jaya Jaiswal';
        $defaultSignatoryRole = 'HR Manager';

        $signatoryName = ! empty($options['signatory_name']) ? (string) $options['signatory_name'] : $defaultSignatoryName;
        $signatoryDesignation = ! empty($options['signatory_designation']) ? (string) $options['signatory_designation'] : $defaultSignatoryRole;

        // Authorized Digital Signature if uploaded by user
        $signatureImageBase64 = null;
        if (! empty($options['signature_base64'])) {
            $signatureImageBase64 = $options['signature_base64'];
        } elseif (! empty($options['signature_image_path']) && file_exists($options['signature_image_path'])) {
            $sigMime = mime_content_type($options['signature_image_path']) ?: 'image/png';
            $signatureImageBase64 = 'data:'.$sigMime.';base64,'.base64_encode((string) file_get_contents($options['signature_image_path']));
        }

        $filename = $this->getPdfFilename($candidate);

        return [
            'candidate' => $candidate,
            'filename' => $filename,
            'salutation' => $salutation,
            'employeeFullName' => $candidate->full_name,
            'employeeId' => $employeeId,
            'role' => $candidate->role_name ?: ($candidate->designation ?: 'Software Developer'),
            'designation' => $candidate->role_name ?: ($candidate->designation ?: 'Software Developer'),
            'department' => $candidate->department?->name ?? 'Engineering',
            'companyOfficialName' => $companyOfficialName,
            'joiningDate' => $joiningDate,
            'joiningDateFormatted' => $joiningDate->format('d F, Y'),
            'lastWorkingDate' => $lastWorkingDate,
            'lastWorkingDateFormatted' => $lastWorkingDate->format('d F, Y'),
            'employmentDuration' => $duration,
            'issueDate' => $issueDate,
            'issueDateFormatted' => $issueDate->format('d F, Y'),
            'refNumber' => $refNumber,
            'signatoryName' => $signatoryName,
            'signatoryDesignation' => $signatoryDesignation,
            'letterheadBase64' => $letterheadBase64,
            'headerImageBase64' => $headerImageBase64,
            'footerImageBase64' => $footerImageBase64,
            'footerAddress' => $footerAddress,
            'signatureImageBase64' => $signatureImageBase64,
            'includeDigitalSeal' => $options['include_seal'] ?? true,
        ];
    }

    /**
     * Render the Blade template to HTML string.
     *
     * @param  array<string, mixed>  $options
     */
    public function renderHtml(Candidate $candidate, array $options = []): string
    {
        $data = $this->getLetterData($candidate, $options);

        return view('onboarding.experience_letter_pdf', $data)->render();
    }

    /**
     * Generate the Experience Letter PDF binary string via headless Chromium.
     *
     * @param  array<string, mixed>  $options
     */
    public function generatePdf(Candidate $candidate, array $options = []): string
    {
        if (! $this->isEligible($candidate)) {
            throw new RuntimeException("Experience Letter can only be generated for Approved candidates. Candidate #{$candidate->id} current status is '{$candidate->onboarding_status}'.");
        }

        $html = $this->renderHtml($candidate, $options);

        $tempDir = storage_path('app/temp');
        if (! File::exists($tempDir)) {
            File::makeDirectory($tempDir, 0755, true);
        }

        $uniqueId = Str::random(16);
        $tempHtmlPath = "{$tempDir}/exp_letter_{$candidate->id}_{$uniqueId}.html";
        $tempPdfPath = "{$tempDir}/exp_letter_{$candidate->id}_{$uniqueId}.pdf";
        $userDataDir = "{$tempDir}/chromium_profile_{$candidate->id}_{$uniqueId}";

        File::put($tempHtmlPath, $html);

        if (! File::exists($userDataDir)) {
            File::makeDirectory($userDataDir, 0755, true);
        }

        $binaries = $this->getAvailableChromiumBinaries();

        if (empty($binaries)) {
            File::delete($tempHtmlPath);
            $this->cleanDirectory($userDataDir);
            throw new RuntimeException('Chromium binary (Chrome or Edge) not found on host machine to generate PDF.');
        }

        $lastError = '';
        $pdfGenerated = false;

        $escapedPdf = escapeshellarg($tempPdfPath);
        $escapedHtml = escapeshellarg($tempHtmlPath);
        $escapedUserDataDir = escapeshellarg($userDataDir);

        foreach ($binaries as $browserPath) {
            $escapedBrowser = escapeshellarg($browserPath);

            // Flags required for headless execution in Windows web server / background processes
            $flagVariants = [
                "--headless=new --disable-gpu --no-sandbox --disable-dev-shm-usage --disable-crash-reporter --crash-dumps-dir={$escapedUserDataDir} --user-data-dir={$escapedUserDataDir} --no-pdf-header-footer --print-to-pdf={$escapedPdf} {$escapedHtml}",
                "--headless --disable-gpu --no-sandbox --disable-dev-shm-usage --disable-crash-reporter --crash-dumps-dir={$escapedUserDataDir} --user-data-dir={$escapedUserDataDir} --no-pdf-header-footer --print-to-pdf={$escapedPdf} {$escapedHtml}",
            ];

            foreach ($flagVariants as $flags) {
                if (File::exists($tempPdfPath)) {
                    File::delete($tempPdfPath);
                }

                $command = "{$escapedBrowser} {$flags}";
                $result = Process::timeout(30)->run($command);

                if (File::exists($tempPdfPath) && File::size($tempPdfPath) > 0) {
                    $pdfGenerated = true;
                    break 2;
                }

                $lastError = trim($result->errorOutput() ?: $result->output());
            }
        }

        try {
            if (! $pdfGenerated || ! File::exists($tempPdfPath) || File::size($tempPdfPath) === 0) {
                throw new RuntimeException('PDF generation failed: '.($lastError ?: 'Chromium process terminated without creating PDF file.'));
            }

            $pdfBinary = (string) File::get($tempPdfPath);
        } finally {
            // Clean up temporary files and profile directory
            if (File::exists($tempHtmlPath)) {
                File::delete($tempHtmlPath);
            }
            if (File::exists($tempPdfPath)) {
                File::delete($tempPdfPath);
            }
            $this->cleanDirectory($userDataDir);
        }

        return $pdfBinary;
    }

    /**
     * Safely delete a directory and suppress locked file warnings on Windows.
     */
    protected function cleanDirectory(string $path): void
    {
        if (! File::exists($path)) {
            return;
        }

        try {
            File::deleteDirectory($path);
        } catch (\Throwable) {
            // Background browser release may retain lock temporarily
        }
    }

    /**
     * Generate standard dynamic filename: Experience_Letter_EmployeeName_EmployeeID.pdf
     */
    public function getPdfFilename(Candidate $candidate): string
    {
        $safeName = trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $candidate->full_name), '_');
        if (empty($safeName)) {
            $safeName = 'Employee';
        }

        $candId = 'CAND'.str_pad((string) $candidate->id, 4, '0', STR_PAD_LEFT);

        return "Experience_Letter_{$safeName}_{$candId}.pdf";
    }

    /**
     * Calculate human-readable duration between two dates.
     */
    public function calculateDuration(Carbon $joinDate, Carbon $lastDate): string
    {
        if ($lastDate->lessThan($joinDate)) {
            $temp = $joinDate;
            $joinDate = $lastDate;
            $lastDate = $temp;
        }

        $diff = $joinDate->diff($lastDate);
        $years = (int) $diff->y;
        $months = (int) $diff->m;
        $days = (int) $diff->d;

        $parts = [];
        if ($years > 0) {
            $parts[] = $years.' '.($years === 1 ? 'Year' : 'Years');
        }
        if ($months > 0) {
            $parts[] = $months.' '.($months === 1 ? 'Month' : 'Months');
        }

        if (empty($parts)) {
            if ($days > 0) {
                $parts[] = $days.' '.($days === 1 ? 'Day' : 'Days');
            } else {
                $parts[] = '1 Day';
            }
        }

        return implode(', ', $parts);
    }

    /**
     * Locate all installed Chrome or Edge executables on Windows/Linux.
     *
     * @return array<int, string>
     */
    public function getAvailableChromiumBinaries(): array
    {
        $possiblePaths = [
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            '/usr/bin/google-chrome',
            '/usr/bin/chromium-browser',
            '/usr/bin/chromium',
        ];

        return array_values(array_filter($possiblePaths, fn ($path) => file_exists($path)));
    }

    /**
     * Locate first installed Chrome or Edge executable.
     */
    public function findChromiumBinary(): ?string
    {
        $binaries = $this->getAvailableChromiumBinaries();

        return $binaries[0] ?? null;
    }
}
