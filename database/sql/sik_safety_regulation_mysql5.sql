-- SIK "Safety Regulation": when Extend Approval adds an approver of department SAFETY, a Safety Regulation document is generated
-- for the requester to download, sign and upload again; that approver cannot approve until it is uploaded. The requester is reminded
-- (WPS bell + email) 3 and 7 days after it was generated. Shared by the main app and WPS (mysql5 / tenancy DB).
-- Run on dbtenancytest first, then live before deploying. Safe to re-run.
CREATE TABLE IF NOT EXISTS `trsafetyreg` (
  `id`                  bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `doctype`             varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SIK',
  `refnbr`              varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'permit number, e.g. SIK261200023',
  `siteid`              varchar(5)  COLLATE utf8mb4_unicode_ci NOT NULL,
  `approval_id`         bigint(20) unsigned NULL COMMENT 'trapproval.id of the SAFETY approver that is blocked',
  `safety_user`         varchar(50) COLLATE utf8mb4_unicode_ci NULL,
  `requester`           varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'user who created the permit',
  `attachment_id`       bigint(20) unsigned NULL COMMENT 'msattachment.id of the generated document',
  `signed_attachment_id` bigint(20) unsigned NULL COMMENT 'msattachment.id of the signed copy uploaded by the requester',
  `status`              char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'P' COMMENT 'P waiting for the upload, U uploaded, X cancelled',
  `generated_user`      varchar(50) COLLATE utf8mb4_unicode_ci NULL,
  `generated_datetime`  datetime NOT NULL,
  `uploaded_user`       varchar(50) COLLATE utf8mb4_unicode_ci NULL,
  `uploaded_datetime`   datetime NULL,
  `remind3_datetime`    datetime NULL COMMENT 'when the day-3 reminder was sent',
  `remind7_datetime`    datetime NULL COMMENT 'when the day-7 reminder was sent',
  PRIMARY KEY (`id`),
  KEY `idx_safetyreg_doc` (`doctype`, `refnbr`, `status`),
  KEY `idx_safetyreg_status` (`status`, `generated_datetime`),
  KEY `idx_safetyreg_approval` (`approval_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
