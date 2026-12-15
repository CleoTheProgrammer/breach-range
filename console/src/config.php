<?php
session_start();
date_default_timezone_set('Africa/Johannesburg');
define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_NAME', getenv('DB_NAME') ?: 'console');
define('DB_USER', getenv('DB_USER') ?: 'console_app');
define('DB_PASS', getenv('DB_PASS') ?: 'console-strong-pw');
// Target base URL, picked up dynamically from the host the player used to reach the
// console (so the Launch link always matches the address in their browser), with the
// published target port. No hardcoded or baked-in IP.
$__host = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? '127.0.0.1'), PHP_URL_HOST) ?: '127.0.0.1';
define('TARGET_URL', 'http://' . $__host . ':' . (getenv('TARGET_PORT') ?: '8080'));
unset($__host);
define('FLAG_PEPPER', getenv('FLAG_PEPPER') ?: 'dev-pepper');
define('PTS_FLAG', 100);
define('PTS_QUIZ', 50);
define('INSTRUCTOR_PASSWORD', getenv('INSTRUCTOR_PASSWORD') ?: 'change-me-instructor');
