<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;

class JoiningFormPdfService
{
    /**
     * Render the HTML string for the Employee Joining Form.
     */
    public function renderHtml(Employee $employee): string
    {
        $data = $this->getFormData($employee);

        return view('employees.joining_form_pdf', $data)->render();
    }

    /**
     * Gather structured data for the Joining Form PDF.
     *
     * @return array<string, mixed>
     */
    public function getFormData(Employee $employee): array
    {
        $company = $employee->company;
        $companyName = $company?->name ?? 'HighbrowHR';
        $companyLower = strtolower($companyName);

        $headerImageBase64 = null;
        $footerImageBase64 = null;

        if (str_contains($companyLower, 'saparito')) {
            $headerPath = public_path('images/letterheads/saparito_header.png');
            if (file_exists($headerPath)) {
                $headerImageBase64 = 'data:image/png;base64,'.base64_encode((string) file_get_contents($headerPath));
            }
        } elseif (str_contains($companyLower, 'aripl')) {
            $headerPath = public_path('images/letterheads/aripl_header.png');
            if (file_exists($headerPath)) {
                $headerImageBase64 = 'data:image/png;base64,'.base64_encode((string) file_get_contents($headerPath));
            }
            $footerPath = public_path('images/letterheads/aripl_footer.png');
            if (file_exists($footerPath)) {
                $footerImageBase64 = 'data:image/png;base64,'.base64_encode((string) file_get_contents($footerPath));
            }
        } else {
            $headerPath = public_path('images/letterheads/hbts_header.png');
            if (file_exists($headerPath)) {
                $headerImageBase64 = 'data:image/png;base64,'.base64_encode((string) file_get_contents($headerPath));
            }
        }

        // Candidate and documents resolution
        $candidate = $employee->candidate;
        $documents = $candidate ? $candidate->documents : collect();

        // Passport photo base64
        $photoBase64 = null;
        $photoDoc = $documents->firstWhere('document_type', 'passport_photo');
        if ($photoDoc && file_exists(storage_path('app/'.$photoDoc->file_path))) {
            $path = storage_path('app/'.$photoDoc->file_path);
            $mime = mime_content_type($path) ?: 'image/jpeg';
            $photoBase64 = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
        }

        // Digital signature base64
        $signatureBase64 = null;
        $sigDoc = $documents->firstWhere('document_type', 'digital_signature');
        if ($sigDoc && file_exists(storage_path('app/'.$sigDoc->file_path))) {
            $path = storage_path('app/'.$sigDoc->file_path);
            $mime = mime_content_type($path) ?: 'image/png';
            $signatureBase64 = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
        }

        return [
            'employee' => $employee,
            'candidate' => $candidate,
            'company' => $company,
            'documents' => $documents,
            'headerImageBase64' => $headerImageBase64,
            'footerImageBase64' => $footerImageBase64,
            'photoBase64' => $photoBase64,
            'signatureBase64' => $signatureBase64,
        ];
    }

    /**
     * Generate the PDF binary for an Employee Joining Form.
     */
    public function generatePdf(Employee $employee): string
    {
        $html = $this->renderHtml($employee);

        $tempDir = storage_path('app/temp');
        if (! File::exists($tempDir)) {
            File::makeDirectory($tempDir, 0755, true);
        }

        $uniqueId = Str::random(16);
        $tempHtmlPath = "{$tempDir}/joining_form_{$employee->id}_{$uniqueId}.html";
        $tempPdfPath = "{$tempDir}/joining_form_{$employee->id}_{$uniqueId}.pdf";
        $userDataDir = "{$tempDir}/chromium_profile_{$employee->id}_{$uniqueId}";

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

            return (string) File::get($tempPdfPath);
        } finally {
            if (File::exists($tempHtmlPath)) {
                File::delete($tempHtmlPath);
            }
            if (File::exists($tempPdfPath)) {
                File::delete($tempPdfPath);
            }
            $this->cleanDirectory($userDataDir);
        }
    }

    /**
     * Get candidate Chromium/Edge/Chrome executable binaries on Windows and Linux.
     *
     * @return array<int, string>
     */
    protected function getAvailableChromiumBinaries(): array
    {
        $binaries = [
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            '/usr/bin/google-chrome',
            '/usr/bin/chromium-browser',
            '/usr/bin/chromium',
        ];

        return array_values(array_filter($binaries, fn (string $path) => file_exists($path)));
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
            // Suppress background file-lock warning
        }
    }

    /**
     * Filename for downloading.
     */
    public function getPdfFilename(Employee $employee): string
    {
        $safeName = trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $employee->full_name), '_') ?: 'Employee';
        $safeCode = trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $employee->employee_code), '_') ?: 'EMP';

        return "Employee_Joining_Form_{$safeCode}_{$safeName}.pdf";
    }
}
