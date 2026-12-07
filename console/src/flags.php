<?php
require_once __DIR__ . '/config.php';
// Per-stage peppers: Stage 1 flags are derived with PEPPER_S1, Stage 2 with
// PEPPER_S2, Stage 3 with PEPPER_S3, each matching the pepper on that stage's
// services. So RCE on one stage's box (which leaks its pepper) cannot forge the
// other stages' flags. The console holds all three peppers to validate.
function stage_pepper($stage) {
    $map = [1 => 'PEPPER_S1', 2 => 'PEPPER_S2', 3 => 'PEPPER_S3'];
    $env = $map[(int)$stage] ?? 'PEPPER_S1';
    return getenv($env) ?: (getenv('FLAG_PEPPER') ?: 'dev-pepper');
}
function cflag($key, $vuln) {
    $ch = function_exists('challenges') ? challenges() : [];
    $stage = isset($ch[$vuln]) ? (int)($ch[$vuln]['stage'] ?? 1) : 1;
    return 'FLAG{' . $vuln . '_' . substr(hash_hmac('sha256', $vuln . '|' . $key, stage_pepper($stage)), 0, 12) . '}';
}
