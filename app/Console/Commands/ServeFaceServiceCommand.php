<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

#[Signature('face:serve {--port=5050 : The port to serve the face verification microservice on}')]
#[Description('Start the Python Biometric Face Verification Microservice (OpenCV + Liveness detection)')]
class ServeFaceServiceCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $port = (string) $this->option('port');
        $scriptPath = base_path('python_service/face_service.py');

        if (! file_exists($scriptPath)) {
            $this->error("Python microservice script not found at: {$scriptPath}");

            return self::FAILURE;
        }

        $this->info("Starting HighbrowHR Face Verification Microservice on port {$port}...");
        $this->comment("Press Ctrl+C to stop the service.\n");

        $process = new Process(['python', $scriptPath], base_path(), [
            'FACE_SERVICE_PORT' => $port,
            'PYTHONUNBUFFERED' => '1',
        ]);

        $process->setTimeout(null);

        $process->run(function ($type, $buffer): void {
            $this->output->write($buffer);
        });

        return self::SUCCESS;
    }
}
