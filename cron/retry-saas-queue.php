<?php
/**
 * SaaS submission queue retry processor (WS-B) — run via cron.
 * Recommended schedule: every 10 minutes.
 * cPanel command:
 *   php /home/greencj2s3n6/public_html/cron/retry-saas-queue.php
 *
 * Drains saas_submission_queue: re-submits any pending row whose
 * next_attempt_at has passed to the finflow/cocopay SaaS intake endpoint, then
 * classifies the result and updates the row (done / retry with backoff /
 * failed). The applicant was already emailed + saved locally at submit time, so
 * this cron is purely best-effort delivery of the application into the SaaS.
 *
 * Backoff grows with each failed attempt (saasRetryBackoff); after 10 attempts
 * the row is marked 'failed' and an alert is written to the error log.
 * last_error never stores the full SaaS body — status + a short error only.
 *
 * Blocks direct browser access.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

define('ABSPATH_CRON', dirname(__DIR__) . '/');
require_once ABSPATH_CRON . 'includes/config.php';
require_once ABSPATH_CRON . 'includes/saas_client.php';

$PLACEHOLDER_TENANT = '00000000-0000-0000-0000-000000000000';
$BATCH_LIMIT = 20;
$ts = date('Y-m-d H:i:s');

// Claim due rows
$stmt = $pdo->prepare(
    "SELECT id, payload, attempts FROM saas_submission_queue
     WHERE status = 'pending' AND (next_attempt_at IS NULL OR next_attempt_at <= NOW())
     ORDER BY id ASC
     LIMIT {$BATCH_LIMIT}"
);
$stmt->execute();
$rows = $stmt->fetchAll();

if (!$rows) {
    echo "[{$ts}] saas_submission_queue: nothing due.\n";
    return;
}

$markDone   = $pdo->prepare("UPDATE saas_submission_queue SET status='done', saas_application_id = ?, updated_at = NOW() WHERE id = ?");
$markRetry  = $pdo->prepare("UPDATE saas_submission_queue SET payload = ?, attempts = ?, last_error = ?, next_attempt_at = DATE_ADD(NOW(), INTERVAL ? SECOND), updated_at = NOW() WHERE id = ?");
$markFailed = $pdo->prepare("UPDATE saas_submission_queue SET status='failed', last_error = ?, updated_at = NOW() WHERE id = ?");

$processed = 0; $done = 0; $queued = 0; $failed = 0;

foreach ($rows as $row) {
    $processed++;
    try {
        $payload = json_decode($row['payload'], true);
        if (!is_array($payload)) {
            $markFailed->execute(['invalid payload json', $row['id']]);
            $failed++;
            continue;
        }

        // Re-resolve the tenant if it was deferred at submit time (slug didn't
        // resolve then). Keep the row pending if it still won't resolve.
        if (($payload['tenantId'] ?? '') === $PLACEHOLDER_TENANT) {
            $tid = saasGetTenantId();
            if ($tid === null) {
                $n = (int)$row['attempts'] + 1;
                $backoff = saasRetryBackoff($n);
                $markRetry->execute([$row['payload'], $n, 'tenant unresolved', $backoff, $row['id']]);
                $queued++;
                continue;
            }
            $payload['tenantId'] = $tid;
        }

        [$status, $body] = saasSubmitApplication($payload);

        switch (classifySaasResult($status, $body)) {
            case 'done':
                $saasId = (is_array($body) && !empty($body['id'])) ? (string)$body['id'] : null;
                $markDone->execute([$saasId, $row['id']]);
                $done++;
                break;

            case 'retry':
                $err = is_array($body) ? (string)($body['error'] ?? '') : '';
                $lastError = 'HTTP ' . $status . ' ' . substr($err, 0, 200);
                $n = (int)$row['attempts'] + 1;
                if ($n >= 10) {
                    $markFailed->execute([$lastError, $row['id']]);
                    $failed++;
                    error_log('[retry-saas-queue] ALERT row ' . $row['id'] . ' failed after ' . $n . ' attempts: ' . $lastError);
                } else {
                    $backoff = saasRetryBackoff($n);
                    // Persist any re-resolved tenantId back into the payload.
                    $newPayload = json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
                    $markRetry->execute([$newPayload, $n, $lastError, $backoff, $row['id']]);
                    $queued++;
                }
                break;

            case 'failed':
            default:
                $err = is_array($body) ? (string)($body['error'] ?? '') : '';
                $lastError = 'HTTP ' . $status . ' ' . substr($err, 0, 200);
                $markFailed->execute([$lastError, $row['id']]);
                $failed++;
                error_log('[retry-saas-queue] ALERT row ' . $row['id'] . ' permanently failed: ' . $lastError);
                break;
        }
    } catch (Throwable $e) {
        // A bad row must not abort the batch — log and move on.
        error_log('[retry-saas-queue] row ' . $row['id'] . ' error: ' . $e->getMessage());
    }
}

echo "[{$ts}] saas_submission_queue: {$processed} processed, {$done} done, {$queued} re-queued, {$failed} failed (of " . count($rows) . " due).\n";
