-- =====================================================================
-- RankGrow — Phase 4 upgrade for databases created in Phase 1-3.
-- Fresh installs do NOT need this file: schema.sql already contains
-- these columns. Run once against an existing database, then re-import
-- seed.sql to refresh plan keyword limits (Free 3 / Pro 25 / Business 100).
-- =====================================================================

USE rankgrow;

-- Featured Promotion purchases remember which website to feature.
ALTER TABLE payments
    ADD COLUMN website_id BIGINT UNSIGNED NULL
        COMMENT 'For Featured Promotion purchases: the website to feature'
        AFTER subscription_id,
    ADD KEY idx_payments_website (website_id),
    ADD CONSTRAINT fk_payments_website FOREIGN KEY (website_id)
        REFERENCES websites (id) ON DELETE SET NULL;

-- One Razorpay order maps to exactly one payment row (idempotency).
ALTER TABLE payments
    ADD UNIQUE KEY uq_payments_gateway_order (gateway_order_id);

-- Search Console properties are mapped to a RankGrow website.
ALTER TABLE oauth_connections
    ADD COLUMN website_id BIGINT UNSIGNED NULL
        COMMENT 'RankGrow website this property is mapped to'
        AFTER property_url,
    ADD KEY idx_oauth_website (website_id),
    ADD CONSTRAINT fk_oauth_website FOREIGN KEY (website_id)
        REFERENCES websites (id) ON DELETE SET NULL;

-- Site settings (UPI QR checkout details) + UPI payment fields.
CREATE TABLE IF NOT EXISTS settings (
    setting_key   VARCHAR(120) NOT NULL PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                  ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE payments
    MODIFY status ENUM('created','pending_verification','paid','failed','rejected','refunded')
        NOT NULL DEFAULT 'created',
    ADD COLUMN reference_code VARCHAR(40) NULL COMMENT 'Unique reference shown to payer (UPI note)' AFTER method,
    ADD COLUMN utr VARCHAR(64) NULL COMMENT 'UPI transaction reference submitted by payer' AFTER reference_code,
    ADD COLUMN proof_path VARCHAR(500) NULL COMMENT 'Optional payment screenshot upload' AFTER utr,
    ADD COLUMN admin_note VARCHAR(1000) NULL COMMENT 'Admin rejection reason shown to payer' AFTER proof_path,
    ADD UNIQUE KEY uq_payments_utr (utr),
    ADD UNIQUE KEY uq_payments_reference (reference_code);
