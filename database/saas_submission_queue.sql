-- WS-B: finflow/cocopay SaaS intake retry queue.
-- Every public application is POSTed to the SaaS at submit time; if that POST
-- fails (transport error / 5xx), the payload is parked here and drained by
-- cron/retry-saas-queue.php with exponential backoff. The applicant is always
-- emailed + saved locally at submit time regardless, so this queue is purely
-- best-effort delivery of the application into the SaaS.
CREATE TABLE IF NOT EXISTS `saas_submission_queue` (
  `id`                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payload`            LONGTEXT        NOT NULL,              -- full JSON body for POST /applications
  `applicant_email`    VARCHAR(255)    NOT NULL DEFAULT '',   -- for support triage only
  `applicant_name`     VARCHAR(255)    NOT NULL DEFAULT '',
  `status`             ENUM('pending','done','failed') NOT NULL DEFAULT 'pending',
  `attempts`           INT UNSIGNED    NOT NULL DEFAULT 0,
  `last_error`         VARCHAR(255)    NULL,                  -- status + short error, never the full body
  `saas_application_id` VARCHAR(64)    NULL,                  -- UUID returned on success
  `next_attempt_at`    DATETIME        NULL,                  -- NULL = due now
  `created_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_due` (`status`, `next_attempt_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
