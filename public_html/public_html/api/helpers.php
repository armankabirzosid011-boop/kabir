<?php
/**
 * API Helper Functions
 *
 * Common utilities for all API endpoints.
 */

require_once __DIR__ . '/config_loader.php';
require_once __DIR__ . '/response.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/db_helper.php';

// ─── Response Helpers ─────────────────────────────────────────────────────
// All endpoints ultimately return via the standard Response class.
// These legacy helpers are retained as thin aliases so existing endpoints
// automatically conform to the Response::ok()/Response::error() architecture.

function jsonResponse(mixed $data, int $statusCode = 200): void {
    if (is_array($data) && isset($data['success'])) {
        if ($data['success']) {
            Response::ok($data['data'] ?? null, $data['message'] ?? 'Success', $statusCode ?: 200);
        }
        Response::error($data['message'] ?? 'Error', $statusCode ?: 400, $data['errors'] ?? null);
    }
    Response::sendJson($data, $statusCode);
}

function successResponse(mixed $data = null, string $message = 'Success'): void {
    Response::ok($data, $message, 200);
}

function errorResponse(string $message, int $statusCode = 400, mixed $errors = null): void {
    Response::error($message, $statusCode, $errors);
}

// ─── Request Helpers ──────────────────────────────────────────────────────

function getJsonInput(): array {
    $raw = file_get_contents('php://input');
    if (empty($raw)) return [];
    $data = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        errorResponse('Invalid JSON input', 400);
    }
    return $data ?? [];
}

function getParam(string $key, mixed $default = null): mixed {
    // Check GET, POST, then JSON body
    if (isset($_GET[$key])) return $_GET[$key];
    if (isset($_POST[$key])) return $_POST[$key];
    
    static $jsonInput = null;
    if ($jsonInput === null) {
        $jsonInput = getJsonInput();
    }
    return $jsonInput[$key] ?? $default;
}

function getMethod(): string {
    // For CLI (php -r, cron jobs), return 'CLI' so requireMethod() passes through
    return $_SERVER['REQUEST_METHOD'] ?? 'CLI';
}

function requireMethod(string ...$methods): void {
    $method = getMethod();
    // Allow CLI mode to pass through for cron jobs / maintenance scripts
    if ($method === 'CLI') return;
    if (!in_array($method, $methods)) {
        errorResponse('Method not allowed. Allowed: ' . implode(', ', $methods), 405);
    }
}

// ─── Rate Limiting ─────────────────────────────────────────────────────────

function checkRateLimit(string $identifier = '', int $maxAttempts = 100, int $windowSeconds = 60): void {
    if (empty($identifier)) {
        $identifier = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    // Use provided limits or fall back to configuration defaults
    if ($maxAttempts <= 0) $maxAttempts = RATE_LIMIT_MAX;
    if ($windowSeconds <= 0) $windowSeconds = RATE_LIMIT_WINDOW;
    
    $rateLimitDir = __DIR__ . '/../../server-data/ratelimit';
    if (!is_dir($rateLimitDir)) {
        mkdir($rateLimitDir, 0755, true);
    }
    
    $file = $rateLimitDir . '/' . md5($identifier) . '.json';
    
    $data = ['count' => 0, 'reset' => time() + $windowSeconds];
    if (file_exists($file)) {
        $existing = json_decode(file_get_contents($file), true);
        if ($existing && isset($existing['reset'])) {
            if (time() < $existing['reset']) {
                $data = $existing;
            }
        }
    }
    
    $data['count']++;
    
    if ($data['count'] > $maxAttempts) {
        $retryAfter = $data['reset'] - time();
        header('Retry-After: ' . $retryAfter);
        errorResponse('Rate limit exceeded. Try again later.', 429, [
            'retry_after' => $retryAfter,
            'limit' => $maxAttempts,
            'window' => $windowSeconds,
        ]);
    }
    
    file_put_contents($file, json_encode($data), LOCK_EX);
}

// ─── Input Validation ──────────────────────────────────────────────────────

function validateRequired(array $data, array $fields): ?array {
    $missing = [];
    foreach ($fields as $field) {
        if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
            $missing[] = $field;
        }
    }
    return empty($missing) ? null : $missing;
}

function sanitizeString(string $value): string {
    $value = strip_tags($value);
    $value = trim($value);
    return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function sanitizeEmail(string $email): string {
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? strtolower($email) : '';
}

function sanitizePhone(string $phone): string {
    // Allow digits, +, -, (, ), and spaces
    return preg_replace('/[^0-9+\-\(\) ]/', '', trim($phone));
}

// ─── Password Validation ───────────────────────────────────────────────────

function validatePasswordStrength(string $password): ?string {
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must contain at least one uppercase letter';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must contain at least one lowercase letter';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one number';
    }
    if (!preg_match('/[!@#$%^&*()_\-+={}[\]|:;"\'<>,.?\/~`]/', $password)) {
        return 'Password must contain at least one special character';
    }
    return null; // Password is strong
}

// ─── Pagination ────────────────────────────────────────────────────────────

function getPaginationParams(): array {
    $page = max(1, (int) getParam('page', 1));
    $limit = min(100, max(1, (int) getParam('limit', 20)));
    $offset = ($page - 1) * $limit;
    
    return [
        'page' => $page,
        'limit' => $limit,
        'offset' => $offset,
    ];
}

function paginatedResponse(array $items, int $total, int $page, int $limit): void {
    $totalPages = ceil($total / $limit);
    
    successResponse([
        'items' => $items,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => $totalPages,
            'has_more' => $page < $totalPages,
        ],
    ]);
}

// ─── File Upload Helpers ───────────────────────────────────────────────────

function handleFileUpload(string $fieldName, string $subDir = ''): ?string {
    if (!isset($_FILES[$fieldName])) {
        return null;
    }
    
    $file = $_FILES[$fieldName];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        errorResponse('The uploaded file could not be received.', 400);
    }
    if (!isset($file['tmp_name'], $file['name'], $file['size'])
        || !is_uploaded_file($file['tmp_name'])) {
        errorResponse('Invalid uploaded file.', 400);
    }
    
    // Validate file size
    if (!is_numeric($file['size']) || (int) $file['size'] < 1) {
        errorResponse('The uploaded file is empty or invalid.', 400);
    }
    if ((int) $file['size'] > MAX_UPLOAD_SIZE) {
        errorResponse('File too large. Maximum: ' . (MAX_UPLOAD_SIZE / 1024 / 1024) . 'MB', 413);
    }
    
    // Validate extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
        errorResponse('File type not allowed. Allowed: ' . implode(', ', ALLOWED_EXTENSIONS), 415);
    }
    
    // Validate MIME type
    $allowedMimesByExtension = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    ];
    if (!isset($allowedMimesByExtension[$ext])) {
        errorResponse('File type not allowed.', 415);
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        errorResponse('Unable to validate the uploaded file type.', 500);
    }
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!is_string($mimeType) || !in_array($mimeType, $allowedMimesByExtension[$ext], true)) {
        errorResponse('Invalid file type.', 415);
    }
    
    if ($subDir !== '' && !preg_match('/^[a-zA-Z0-9_-]{1,40}$/', $subDir)) {
        errorResponse('Invalid upload destination.', 422);
    }

    $baseUploadDir = realpath(UPLOAD_DIR);
    if ($baseUploadDir === false) {
        if (!mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
            errorResponse('Unable to initialize the upload directory.', 500);
        }
        $baseUploadDir = realpath(UPLOAD_DIR);
    }
    if ($baseUploadDir === false) {
        errorResponse('Unable to resolve the upload directory.', 500);
    }

    $uploadDir = $baseUploadDir . DIRECTORY_SEPARATOR . ($subDir !== '' ? $subDir : '');
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        errorResponse('Unable to create the upload destination.', 500);
    }
    $resolvedUploadDir = realpath($uploadDir);
    if ($resolvedUploadDir === false
        || ($resolvedUploadDir !== $baseUploadDir
            && !str_starts_with($resolvedUploadDir, $baseUploadDir . DIRECTORY_SEPARATOR))) {
        errorResponse('Invalid upload destination.', 422);
    }
    
    // Generate unique filename
    $filename = uniqid() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $filepath = $resolvedUploadDir . DIRECTORY_SEPARATOR . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        errorResponse('Failed to save uploaded file', 500);
    }
    
    return UPLOAD_URL . '/' . ($subDir !== '' ? $subDir . '/' : '') . $filename;
}

// ─── Logging ───────────────────────────────────────────────────────────────

function logAudit(
    int|null $userId,
    int|null $patientId,
    string $action,
    string $entityType,
    int|null $entityId = null,
    mixed $oldValues = null,
    mixed $newValues = null
): void {
    try {
        $db = Database::getInstance();
        // Use null for unauthenticated actions — FK is ON DELETE SET NULL
        // Verify user_id exists in users table to prevent FK violations
        $safeUserId = null;
        if ($userId !== null && $userId > 0) {
            $checkStmt = $db->prepare('SELECT 1 FROM users WHERE id = ?');
            $checkStmt->execute([$userId]);
            if ($checkStmt->fetchColumn()) {
                $safeUserId = $userId;
            }
        }
        // Verify patient_id exists in patients table if provided
        $safePatientId = null;
        if ($patientId !== null && $patientId > 0) {
            $checkStmt = $db->prepare('SELECT 1 FROM patients WHERE id = ?');
            $checkStmt->execute([$patientId]);
            if ($checkStmt->fetchColumn()) {
                $safePatientId = $patientId;
            }
        }
        $stmt = $db->prepare('
            INSERT INTO audit_logs (user_id, patient_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent)
            VALUES (:user_id, :patient_id, :action, :entity_type, :entity_id, :old_values, :new_values, :ip_address, :user_agent)
        ');
        $stmt->execute([
            ':user_id' => $safeUserId,
            ':patient_id' => $safePatientId,
            ':action' => $action,
            ':entity_type' => $entityType,
            ':entity_id' => $entityId,
            ':old_values' => $oldValues ? json_encode($oldValues) : null,
            ':new_values' => $newValues ? json_encode($newValues) : null,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? ($_SERVER['SERVER_ADDR'] ?? '127.0.0.1'),
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'CLI',
        ]);
    } catch (\Exception $e) {
        error_log('Audit log failed: ' . $e->getMessage());
    }
}

// ─── CORS & Pre-flight ─────────────────────────────────────────────────────

function handleCors(): void {
    // CORS is handled in .htaccess, but ensure pre-flight works
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}