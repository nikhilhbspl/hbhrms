<?php

function testLoginAndDashboard($email, $password)
{
    echo "=== TESTING LOGIN FOR $email ===\n";
    $cookieFile = tempnam(sys_get_temp_dir(), 'cookie_');

    // Step 1: GET /login to extract CSRF token
    $ch = curl_init('http://127.0.0.1:8000/login');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $html = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    preg_match('/name="_token" value="([^"]+)"/', $html, $matches);
    $csrfToken = $matches[1] ?? null;
    echo "  GET /login: HTTP $httpCode, Token found: ".($csrfToken ? 'YES' : 'NO')."\n";

    // Step 2: POST /login
    $ch = curl_init('http://127.0.0.1:8000/login');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        '_token' => $csrfToken,
        'email' => $email,
        'password' => $password,
    ]));
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    $loginResponse = curl_exec($ch);
    $loginStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);
    echo "  POST /login: HTTP $loginStatus -> Redirect: $redirectUrl\n";

    // Step 3: GET /attendance/dashboard
    $ch = curl_init('http://127.0.0.1:8000/attendance/dashboard');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    $dashResponse = curl_exec($ch);
    $dashStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $finalUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);

    echo "  GET /attendance/dashboard: HTTP $dashStatus (URL: $finalUrl)\n";
    if ($dashStatus === 403) {
        echo '  FAILED with 403! Snippet: '.substr(strip_tags($dashResponse), 0, 150)."\n";
    } elseif ($dashStatus === 200) {
        echo '  SUCCESS! Dashboard loaded (Length: '.strlen($dashResponse)." bytes)\n";
    }

    @unlink($cookieFile);
}

testLoginAndDashboard('admin@highbrowhr.com', 'password');
testLoginAndDashboard('hr@highbrowhr.com', 'password');
testLoginAndDashboard('superadmin@highbrowhr.com', 'password');
