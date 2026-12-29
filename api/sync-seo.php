<?php
/**
 * Protected SEO & LLM Synchronization Trigger
 * Requires POST + authenticated admin session + valid CSRF token + rate limit.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/seo-sync.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

// 1. Enforce POST-only
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed. Use POST.']);
    exit;
}

// 2. Require authenticated admin session
if (empty($_SESSION['admin_user']) || !is_array($_SESSION['admin_user'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
    exit;
}

// 3. Enforce CSRF token
$csrfToken = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verifyCsrfToken((string)$csrfToken)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid or expired CSRF token.']);
    exit;
}

// 4. Rate limit (max 1 sync every 15 seconds per session)
$now = time();
$lastSync = (int)($_SESSION['last_seo_sync_ts'] ?? 0);
if ($lastSync > 0 && ($now - $lastSync) < 15) {
    http_response_code(429);
    echo json_encode(['status' => 'error', 'message' => 'Please wait a few seconds before triggering another sync.']);
    exit;
}
$_SESSION['last_seo_sync_ts'] = $now;

try {
    $result = SeoSyncEngine::syncAll('Authenticated Admin Manual Sync');
    echo json_encode([
        'status' => 'success',
        'base_url' => SeoSyncEngine::getBaseUrl(),
        'files' => $result['files'] ?? [],
        'duration_ms' => $result['duration_ms'] ?? 0
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('[SYNC-SEO ERROR] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'SEO synchronization failed. Check server logs.']);
}
