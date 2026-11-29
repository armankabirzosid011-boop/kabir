<?php

$tree = $argv[1] ?? 'main';
$mode = $argv[2] ?? 'suite';
$middleware = $tree === 'nested'
    ? dirname(__DIR__, 2) . '/public_html/api/auth/middleware.php'
    : dirname(__DIR__) . '/auth/middleware.php';

if (!in_array($tree, ['main', 'nested'], true) || !is_file($middleware)) {
    fwrite(STDERR, "Invalid API tree.\n");
    exit(1);
}

require_once $middleware;

if ($mode === 'unauthenticated-child') {
    register_shutdown_function(static function (): void {
        echo "\nHTTP_STATUS=" . http_response_code();
    });
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['SCRIPT_NAME'] = '/api/staff/create.php';
    requireAuth();
}

if ($mode === 'content-admin-denied-child') {
    register_shutdown_function(static function (): void {
        echo "\nHTTP_STATUS=" . http_response_code();
    });
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['SCRIPT_NAME'] = '/api/staff/list.php';
    authorizeApiEndpoint([
        'id' => 7,
        'role' => 'admin_content',
        'session_type' => 'admin_content',
    ]);
    fwrite(STDERR, "Content Admin unexpectedly authorized.\n");
    exit(2);
}

function check(bool $condition, string $message): void {
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

function runScenario(string $tree, string $scenario): string {
    $pipes = [];
    $process = proc_open(
        [PHP_BINARY, __FILE__, $tree, $scenario],
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not launch authorization scenario.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    check($exitCode === 0, "Scenario {$scenario} failed: {$stderr}{$stdout}");
    return $stdout;
}

$contentAdmin = ['id' => 7, 'role' => 'admin_content', 'session_type' => 'admin_content'];
$systemAdmin = ['id' => 1, 'role' => 'admin', 'session_type' => 'user'];
$clinicalUser = ['id' => 2, 'role' => 'medical_officer', 'session_type' => 'user'];

check(isSessionRoleConsistent($contentAdmin), 'Content Admin session identity is accepted.');
check(isSessionRoleConsistent($systemAdmin), 'Full System Admin session identity is accepted.');
check(!isSessionRoleConsistent(['role' => 'admin_content', 'session_type' => 'user']), 'Content Admin cannot impersonate a system user.');
check(!isSessionRoleConsistent(['role' => 'admin', 'session_type' => 'admin_content']), 'System Admin cannot use a Content Admin session.');
check(hasPermission($contentAdmin, 'manage_homepage_content'), 'Content Admin retains approved website content permission.');
check(!hasPermission($contentAdmin, 'manage_settings'), 'Content Admin cannot manage system settings.');
check(!hasPermission($contentAdmin, 'view_all_patients'), 'Content Admin cannot view patient records.');
check(hasPermission($systemAdmin, 'manage_settings'), 'Full System Admin retains system settings permission.');
check(hasPermission($clinicalUser, 'view_assigned_patients'), 'Clinical role retains assigned-patient access.');
check(!hasPermission($clinicalUser, 'manage_users'), 'Clinical role is not granted staff administration.');

$_SERVER['SCRIPT_NAME'] = '/api/frontpage/save.php';
authorizeApiEndpoint($contentAdmin);
check(currentApiEndpoint() === 'frontpage/save.php', 'Endpoint path is resolved for policy checks.');

$unauthenticatedResponse = runScenario($tree, 'unauthenticated-child');
$contentDeniedResponse = runScenario($tree, 'content-admin-denied-child');
check(str_contains($unauthenticatedResponse, 'HTTP_STATUS=401'), 'Unauthenticated requests receive HTTP 401.');
check(str_contains($contentDeniedResponse, 'HTTP_STATUS=403'), 'Content Admin receives HTTP 403 for staff APIs.');

echo strtoupper($tree) . " authorization checks passed.\n";
