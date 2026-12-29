-- =====================================================================
-- RankGrow — Phase 5 upgrade for databases created in Phase 1-4.
-- Adds performance indexes only; no new tables are required
-- (API keys entered in Admin -> Settings are stored in the existing
-- settings table). Safe to run once; if an index already exists your
-- MySQL version may report a duplicate-key-name error for that line —
-- skip it and continue.
-- =====================================================================
USE rankgrow;

ALTER TABLE websites ADD INDEX idx_websites_status_approved (status, approved_at);
ALTER TABLE websites ADD INDEX idx_websites_status_views (status, views_count);
ALTER TABLE websites ADD INDEX idx_websites_category_status (category_id, status);
ALTER TABLE payments ADD INDEX idx_payments_status_created (status, created_at);
ALTER TABLE payments ADD INDEX idx_payments_status_paid (status, paid_at);
ALTER TABLE users ADD INDEX idx_users_status (status);
ALTER TABLE users ADD INDEX idx_users_created (created_at);
