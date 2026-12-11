<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Face Verification Microservice Endpoint
    |--------------------------------------------------------------------------
    |
    | Base URL of the Python face verification and liveness microservice.
    |
    */
    'service_url' => env('FACE_VERIFICATION_SERVICE_URL', 'http://127.0.0.1:5050'),

    /*
    |--------------------------------------------------------------------------
    | API Authentication Key
    |--------------------------------------------------------------------------
    |
    | Secret key shared between Laravel backend and Python microservice.
    |
    */
    'api_key' => env('FACE_VERIFICATION_API_KEY', 'highbrow_hr_face_secure_key_2026'),

    /*
    |--------------------------------------------------------------------------
    | Cosine Similarity Match Threshold
    |--------------------------------------------------------------------------
    |
    | Minimum cosine similarity score (0.0 to 1.0) required to consider
    | the live face verified against the registered facial template.
    | Standard ArcFace/InsightFace threshold is 0.60 (60%).
    |
    */
    'similarity_threshold' => (float) env('FACE_SIMILARITY_THRESHOLD', 0.60),

    /*
    |--------------------------------------------------------------------------
    | Minimum Liveness Score Threshold
    |--------------------------------------------------------------------------
    |
    | Minimum anti-spoofing score to prevent photos/screen playback.
    |
    */
    'liveness_threshold' => (float) env('FACE_LIVENESS_THRESHOLD', 0.50),

    /*
    |--------------------------------------------------------------------------
    | Timeout in Seconds
    |--------------------------------------------------------------------------
    |
    | HTTP request timeout when contacting the Python face service.
    |
    */
    'timeout_seconds' => (int) env('FACE_SERVICE_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Simulation / Fallback Mode (For Automated CI/Unit Testing)
    |--------------------------------------------------------------------------
    |
    | When true or when service is unavailable during testing, uses deterministic
    | mathematical comparison so tests can run in isolated environments.
    |
    */
    'simulation_mode' => (bool) env('FACE_VERIFICATION_SIMULATION', false),
];
