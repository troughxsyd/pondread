<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/config.php';

/**
 * Determine storage folder.
 * Prefers ../pond_readings_storage (one level above public_html) so Hostinger Git auto-deploys
 * never overwrite live pond data when pulling new commits into public_html.
 * Falls back to ./storage (protected by .htaccess) if open_basedir restricts parent access.
 */
function get_storage_dir(): string {
    $parentCandidate = dirname(__DIR__) . '/pond_readings_storage';
    if (@is_dir($parentCandidate) && @is_writable($parentCandidate)) {
        return $parentCandidate;
    }
    if (@mkdir($parentCandidate, 0750, true) && @is_writable($parentCandidate)) {
        return $parentCandidate;
    }

    $localCandidate = __DIR__ . '/storage';
    if (!is_dir($localCandidate)) {
        @mkdir($localCandidate, 0750, true);
    }
    $htaccess = $localCandidate . '/.htaccess';
    if (!file_exists($htaccess)) {
        @file_put_contents($htaccess, "Require all denied\nDeny from all\n");
    }
    return $localCandidate;
}

$storageDir = get_storage_dir();
$dataFile   = $storageDir . '/pond_readings.json';
$seedFile   = __DIR__ . '/seed_data.json';

if (!file_exists($dataFile)) {
    if (file_exists($seedFile)) {
        @copy($seedFile, $dataFile);
    } else {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Missing seed_data.json']);
        exit;
    }
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $raw = @file_get_contents($dataFile);
    if ($raw === false) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Unable to read pond data file.']);
        exit;
    }
    $decoded = json_decode($raw, true);
    echo json_encode([
        'ok'          => true,
        'pinRequired' => (defined('EDIT_PIN') && EDIT_PIN !== ''),
        'storageMode' => (strpos($storageDir, __DIR__) === 0) ? 'local-protected' : 'parent-safe',
        'data'        => $decoded
    ]);
    exit;
}

if ($method === 'POST') {
    $body = file_get_contents('php://input');
    $payload = json_decode($body, true);

    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload.']);
        exit;
    }

    if (defined('EDIT_PIN') && EDIT_PIN !== '') {
        $providedPin = (string)($payload['pin'] ?? '');
        if (!hash_equals((string)EDIT_PIN, $providedPin)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Invalid or missing Edit PIN.']);
            exit;
        }
    }

    $action = $payload['action'] ?? 'save';

    if ($action === 'reset_seed') {
        if (!file_exists($seedFile)) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'seed_data.json not found.']);
            exit;
        }
        @copy($seedFile, $dataFile);
        $decoded = json_decode(file_get_contents($dataFile), true);
        echo json_encode(['ok' => true, 'data' => $decoded]);
        exit;
    }

    if (!isset($payload['data']) || !is_array($payload['data']) || !isset($payload['data']['units'])) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Missing units data structure.']);
        exit;
    }

    $newData = $payload['data'];
    $newData['lastUpdated'] = gmdate('Y-m-d\TH:i:s\Z');

    // Rolling daily backup
    $backupDir = $storageDir . '/backups';
    if (!is_dir($backupDir)) {
        @mkdir($backupDir, 0750, true);
    }
    $dailyBackup = $backupDir . '/pond_readings_' . gmdate('Y-m-d') . '.json';
    if (!file_exists($dailyBackup) && file_exists($dataFile)) {
        @copy($dataFile, $dailyBackup);
    }

    // Atomic write with exclusive lock
    $tmpFile = $dataFile . '.tmp';
    $encoded = json_encode($newData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if (@file_put_contents($tmpFile, $encoded, LOCK_EX) === false || !@rename($tmpFile, $dataFile)) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Failed to write pond data on server.']);
        exit;
    }

    echo json_encode(['ok' => true, 'data' => $newData]);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
