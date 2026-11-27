<?php
/**
 * finflow / cocopay SaaS intake client (WS-B).
 *
 * Greencash's public application form stays the local system of record (saved to
 * salary_advance_applications + emailed to loans). THIS client additionally
 * forwards every application into the shared multi-tenant SaaS as the "greencash"
 * tenant. The forward is best-effort: on failure the payload is queued and the
 * applicant's experience is unaffected (see apply.php + cron/retry-saas-queue.php).
 *
 * Pattern mirrors CocoFinance's includes/saas_client.php. Pure helpers
 * (build/map/classify) are side-effect free so they can be unit-tested; the
 * cURL calls are thin wrappers on top.
 *
 * Contract: packages/shared applicationSubmitSchema (verified Nov 2026).
 */
if (!defined('SAAS_API_BASE')) { require_once __DIR__ . '/config.php'; }

/**
 * Map Greencash's employment_status select value → the SaaS employmentType enum
 * (Permanent|Contract|Temporary|Self-Employed). Returns '' when unmappable so
 * the optional field is simply omitted rather than sent invalid.
 */
function saasMapEmploymentType(string $status): string {
    switch ($status) {
        case 'employed':      return 'Permanent';
        case 'contract':      return 'Contract';
        case 'self_employed': return 'Self-Employed';
        default:              return '';
    }
}

/**
 * Build the JSON body for POST /applications from the already-sanitised $data
 * array apply.php assembles, plus the SaaS documents[] array. Pure.
 *
 * $data uses Greencash form field names (first_name, phone, salary_amount, …);
 * this translates them to the SaaS camelCase schema keys and derives the fields
 * the SaaS needs but the form doesn't collect directly (monthlyExpenses sum,
 * loanTermMonths, salaryPayDay).
 */
function buildGreencashSaasPayload(array $data, array $documents, string $tenantId): array {
    // Expense breakdown → SaaS. The SaaS has rent/groceries/airtime/other buckets;
    // Greencash collects rent/food/transport/other. food→groceries; transport has
    // no SaaS bucket so it's folded into "other". monthlyExpenses stays = the sum.
    $rent      = (float)($data['rent'] ?? 0);
    $food      = (float)($data['food'] ?? 0);
    $transport = (float)($data['transport'] ?? 0);
    $other     = (float)($data['other_expenses'] ?? 0);
    $monthlyExpenses = $rent + $food + $transport + $other;

    $cell = preg_replace('/\D/', '', (string)($data['phone'] ?? ''));

    $payload = [
        'tenantId'        => $tenantId,
        'firstName'       => trim((string)($data['first_name'] ?? '')),
        'lastName'        => trim((string)($data['last_name'] ?? '')),
        'idNumber'        => preg_replace('/\D/', '', (string)($data['id_number'] ?? '')),
        'cellNumber'      => $cell,
        'email'           => trim((string)($data['email'] ?? '')),
        'address'         => trim((string)($data['address'] ?? '')),
        'employerName'    => trim((string)($data['employer_name'] ?? '')),
        'monthlyIncome'   => (float)($data['salary_amount'] ?? 0),
        'monthlyExpenses' => (float)$monthlyExpenses,
        'expenseRent'     => $rent,
        'expenseGroceries' => $food,
        'expenseOther'    => $transport + $other,
        'bankName'        => trim((string)($data['bank_name'] ?? '')),
        'accountNumber'   => trim((string)($data['account_number'] ?? '')),
        'accountType'     => (string)($data['account_type'] ?? ''),
        'loanAmount'      => (float)($data['loan_amount'] ?? 0),
        // Greencash is a one-month salary advance; the form has no term field.
        'loanTermMonths'  => (int)(defined('LOAN_TERM_MONTHS') ? LOAN_TERM_MONTHS : 1),
        // The public form cannot be submitted without ticking the POPIA +
        // credit-assessment consent boxes (required client-side), so consent is
        // implied for any application that reaches this point.
        'popiaConsent'    => true,
        'documents'       => array_values($documents),
    ];

    // ── Optional fields — only sent when valid, so an edge value never 400s ──

    $city = trim((string)($data['city'] ?? ''));
    if ($city !== '') { $payload['city'] = $city; }

    // postalCode must match ^\d{4}$ SaaS-side; Greencash's zip_code isn't
    // format-validated, so only forward it when it already qualifies.
    $zip = trim((string)($data['zip_code'] ?? ''));
    if (preg_match('/^\d{4}$/', $zip)) { $payload['postalCode'] = $zip; }

    // province is a SaaS enum (same SA list the form uses); send as-is when set.
    $province = trim((string)($data['province'] ?? ''));
    if ($province !== '') { $payload['province'] = $province; }

    // employerPhone requires ≥10 digits SaaS-side; omit when shorter.
    $empPhone = preg_replace('/\D/', '', (string)($data['employer_contact'] ?? ''));
    if (strlen($empPhone) >= 10) { $payload['employerPhone'] = $empPhone; }

    $empType = saasMapEmploymentType((string)($data['employment_status'] ?? ''));
    if ($empType !== '') { $payload['employmentType'] = $empType; }

    // occupation ← job_title (SaaS requires min 2 chars when present).
    $occupation = trim((string)($data['job_title'] ?? ''));
    if (mb_strlen($occupation) >= 2) { $payload['occupation'] = $occupation; }

    // salaryPayDay (1–31): the form has no pay-day field, but next_payday_date
    // is captured — derive the day-of-month, useful for the affordability wizard.
    $payday = (string)($data['next_payday_date'] ?? '');
    $ts = $payday !== '' ? strtotime($payday) : false;
    if ($ts !== false) {
        $day = (int)date('j', $ts);
        if ($day >= 1 && $day <= 31) { $payload['salaryPayDay'] = $day; }
    }

    return $payload;
}

/**
 * Build the SaaS documents[] array from apply.php's $uploadedDocs
 * ([{type,name,path}] where path is repo-relative, e.g. "uploads/xxx.pdf").
 * Reads each already-saved file and base64-encodes it. Pure-ish (filesystem
 * read only); skips any file it can't read rather than aborting the submit.
 */
function buildSaasDocuments(array $uploadedDocs): array {
    static $typeMap = [
        'id_document'    => 'ID_COPY',
        'payslip'        => 'PAYSLIP',
        'bank_statement' => 'BANK_STATEMENT',
    ];
    $out = [];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    foreach ($uploadedDocs as $doc) {
        $documentType = $typeMap[$doc['type'] ?? ''] ?? null;
        if ($documentType === null) { continue; }
        $abs = ABSPATH . ltrim((string)($doc['path'] ?? ''), '/\\');
        $bytes = @file_get_contents($abs);
        if ($bytes === false) {
            error_log('[SaaS] could not read document for forward: ' . $abs);
            continue;
        }
        $out[] = [
            'documentType' => $documentType,
            'fileName'     => basename((string)($doc['name'] ?? basename($abs))),
            'fileContent'  => base64_encode($bytes),
            'mimeType'     => $finfo->file($abs) ?: 'application/octet-stream',
        ];
    }
    return $out;
}

/** Low-level GET returning [status, decodedBody]. */
function saasGet(string $path): array {
    $ch = curl_init(SAAS_API_BASE . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errNo = curl_errno($ch); $err = curl_error($ch);
    curl_close($ch);
    if ($body === false || $errNo !== 0) {
        error_log('[SaaS] GET ' . $path . ' transport error (' . $errNo . '): ' . $err);
    }
    return [$status ?: 0, json_decode((string)$body, true)];
}

/** Low-level POST JSON returning [status, decodedBody]. */
function saasPostJson(string $path, array $payload): array {
    $ch = curl_init(SAAS_API_BASE . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_POST           => true,
        // JSON_INVALID_UTF8_SUBSTITUTE: a filename with stray non-UTF-8 bytes
        // must not make json_encode() return false and post an empty body.
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errNo = curl_errno($ch); $err = curl_error($ch);
    curl_close($ch);
    if ($body === false || $errNo !== 0) {
        error_log('[SaaS] POST ' . $path . ' transport error (' . $errNo . '): ' . $err);
    }
    return [$status ?: 0, json_decode((string)$body, true)];
}

/** Fetch the Greencash tenant UUID by slug. Returns string|null. */
function saasGetTenantId(): ?string {
    [$s, $b] = saasGet('/tenants/by-slug/' . rawurlencode(SAAS_TENANT_SLUG));
    return ($s === 200 && !empty($b['id'])) ? (string)$b['id'] : null;
}

/** Submit to the SaaS. Returns [status, decodedBody]. */
function saasSubmitApplication(array $payload): array {
    return saasPostJson('/applications', $payload);
}

/**
 * Retry backoff schedule (seconds) by attempt count. 5m, 15m, 1h, 3h, then
 * capped at 6h. Pure.
 */
function saasRetryBackoff(int $attempts): int {
    static $schedule = [300, 900, 3600, 10800, 21600];
    return $schedule[min(max($attempts, 0), 4)];
}

/**
 * Classify a SaaS submit result into a next-step action. Pure.
 * Returns one of 'done' | 'retry' | 'failed'.
 *   201 + id        → done (accepted)
 *   409             → done (already present — the SaaS de-duped it)
 *   400             → failed (persistent validation error; needs manual fix)
 *   0 / 5xx / other → retry (transient)
 */
function classifySaasResult(int $status, $body): string {
    if ($status === 201 && is_array($body) && !empty($body['id'])) { return 'done'; }
    if ($status === 409) { return 'done'; }
    if ($status === 400) { return 'failed'; }
    return 'retry';
}

/**
 * Build a saas_submission_queue row from a submit payload. Pure.
 * JSON_INVALID_UTF8_SUBSTITUTE mirrors saasPostJson so a stray non-UTF-8 byte
 * never makes json_encode() return false.
 */
function buildSaasQueueRow(array $payload): array {
    return [
        'payload'         => json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE),
        'applicant_email' => (string)($payload['email'] ?? ''),
        'applicant_name'  => trim(((string)($payload['firstName'] ?? '')) . ' ' . ((string)($payload['lastName'] ?? ''))),
    ];
}

/** Insert a pending row into saas_submission_queue for the retry cron. */
function enqueueSaasSubmission(PDO $pdo, array $row): void {
    $stmt = $pdo->prepare(
        'INSERT INTO saas_submission_queue (payload, applicant_email, applicant_name, status, created_at, updated_at) '
        . "VALUES (?, ?, ?, 'pending', NOW(), NOW())"
    );
    $stmt->execute([$row['payload'], $row['applicant_email'], $row['applicant_name']]);
}

/**
 * Forward one application to the SaaS, best-effort. Resolves the tenant,
 * builds + submits the payload, and on any non-terminal failure queues it for
 * the retry cron. NEVER throws to the caller — a SaaS problem must not break the
 * applicant's submission. Returns the SaaS application id on immediate success,
 * or null (queued / will retry / permanently failed-and-logged).
 */
function forwardApplicationToSaas(PDO $pdo, array $data, array $uploadedDocs): ?string {
    try {
        $tenantId = saasGetTenantId();
        $documents = buildSaasDocuments($uploadedDocs);

        if ($tenantId === null) {
            // Can't resolve the tenant right now — queue with a tenant placeholder
            // so the cron re-resolves and submits later. The payload stores the
            // documents already encoded; only tenantId is deferred.
            $payload = buildGreencashSaasPayload($data, $documents, '00000000-0000-0000-0000-000000000000');
            enqueueSaasSubmission($pdo, buildSaasQueueRow($payload));
            error_log('[SaaS] tenant slug "' . SAAS_TENANT_SLUG . '" did not resolve; application queued.');
            return null;
        }

        $payload = buildGreencashSaasPayload($data, $documents, $tenantId);
        [$status, $body] = saasSubmitApplication($payload);

        switch (classifySaasResult($status, $body)) {
            case 'done':
                return (is_array($body) && !empty($body['id'])) ? (string)$body['id'] : null;
            case 'failed':
                $err = is_array($body) ? (string)($body['error'] ?? '') : '';
                error_log('[SaaS] application rejected (HTTP ' . $status . '): ' . substr($err, 0, 200) . ' — queued for review.');
                enqueueSaasSubmission($pdo, buildSaasQueueRow($payload));
                return null;
            case 'retry':
            default:
                enqueueSaasSubmission($pdo, buildSaasQueueRow($payload));
                return null;
        }
    } catch (Throwable $e) {
        // Last-resort guard: a SaaS forward must never surface to the applicant.
        error_log('[SaaS] forwardApplicationToSaas error: ' . $e->getMessage());
        return null;
    }
}
