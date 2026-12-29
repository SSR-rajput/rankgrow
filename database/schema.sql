-- =====================================================================
-- RankGrow — MySQL database schema (Phase 1, complete for all phases)
-- MySQL 8+ / MariaDB 10.4+ · utf8mb4 · InnoDB
-- Import order: schema.sql first, then seed.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS rankgrow
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rankgrow;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. users (admin + normal users; password reset token stored hashed)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id                          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name                        VARCHAR(100)  NOT NULL,
    email                       VARCHAR(190)  NOT NULL,
    password_hash               VARCHAR(255)  NOT NULL,
    role                        ENUM('admin','user') NOT NULL DEFAULT 'user',
    status                      ENUM('active','suspended','banned') NOT NULL DEFAULT 'active',
    email_verified_at           TIMESTAMP NULL DEFAULT NULL,
    password_reset_token_hash   VARCHAR(64)  NULL DEFAULT NULL,
    password_reset_expires_at   TIMESTAMP NULL DEFAULT NULL,
    last_login_at               TIMESTAMP NULL DEFAULT NULL,
    created_at                  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at                  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                                ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role),
    KEY idx_users_reset_token (password_reset_token_hash),
    KEY idx_users_status (status),
    KEY idx_users_created (created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. categories (directory categories)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    slug        VARCHAR(120) NOT NULL,
    description VARCHAR(500) NULL,
    icon        VARCHAR(60)  NULL COMMENT 'Bootstrap Icons class, e.g. bi-laptop',
    sort_order  INT NOT NULL DEFAULT 0,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_categories_slug (slug),
    KEY idx_categories_active_sort (is_active, sort_order)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. websites (submitted websites; approval workflow)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS websites (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           BIGINT UNSIGNED NOT NULL,
    category_id       BIGINT UNSIGNED NULL,
    name              VARCHAR(190) NOT NULL,
    slug              VARCHAR(220) NOT NULL,
    url               VARCHAR(500) NOT NULL,
    domain            VARCHAR(255) NOT NULL COMMENT 'Normalised host, for duplicate detection',
    short_description VARCHAR(300) NOT NULL,
    long_description  TEXT NULL,
    keywords          VARCHAR(500) NULL,
    contact_email     VARCHAR(190) NOT NULL,
    logo_path         VARCHAR(500) NULL,
    screenshot_path   VARCHAR(500) NULL,
    status            ENUM('pending','approved','rejected','changes_requested','suspended')
                      NOT NULL DEFAULT 'pending',
    admin_note        VARCHAR(1000) NULL,
    is_verified       TINYINT(1) NOT NULL DEFAULT 0,
    is_featured       TINYINT(1) NOT NULL DEFAULT 0,
    featured_until    TIMESTAMP NULL DEFAULT NULL,
    views_count       BIGINT UNSIGNED NOT NULL DEFAULT 0,
    submitted_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approved_at       TIMESTAMP NULL DEFAULT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                      ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_websites_slug (slug),
    KEY idx_websites_status (status),
    KEY idx_websites_category (category_id),
    KEY idx_websites_user (user_id),
    KEY idx_websites_domain (domain),
    KEY idx_websites_featured (is_featured, featured_until),
    KEY idx_websites_status_approved (status, approved_at),
    KEY idx_websites_status_views (status, views_count),
    KEY idx_websites_category_status (category_id, status),
    CONSTRAINT fk_websites_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_websites_category FOREIGN KEY (category_id)
        REFERENCES categories (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. listings (listing periods / featured placements for a website)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS listings (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    website_id   BIGINT UNSIGNED NOT NULL,
    user_id      BIGINT UNSIGNED NOT NULL,
    listing_type ENUM('standard','featured') NOT NULL DEFAULT 'standard',
    status       ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
    starts_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ends_at      TIMESTAMP NULL DEFAULT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                 ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_listings_website (website_id),
    KEY idx_listings_user (user_id),
    KEY idx_listings_status_ends (status, ends_at),
    CONSTRAINT fk_listings_website FOREIGN KEY (website_id)
        REFERENCES websites (id) ON DELETE CASCADE,
    CONSTRAINT fk_listings_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. seo_audits (Phase 3)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS seo_audits (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NULL,
    website_id      BIGINT UNSIGNED NULL,
    url             VARCHAR(500) NOT NULL,
    score           TINYINT UNSIGNED NULL COMMENT 'Internal diagnostic score 0-100, not a Google ranking score',
    passed_checks   JSON NULL,
    failed_checks   JSON NULL,
    suggestions     JSON NULL,
    pagespeed_data  JSON NULL COMMENT 'Raw PageSpeed Insights summary (scores + Core Web Vitals)',
    status          ENUM('pending','running','completed','failed') NOT NULL DEFAULT 'pending',
    error_message   VARCHAR(1000) NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_audits_user (user_id),
    KEY idx_audits_website (website_id),
    KEY idx_audits_created (created_at),
    CONSTRAINT fk_audits_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_audits_website FOREIGN KEY (website_id)
        REFERENCES websites (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. keywords (Phase 4 — Search Console based)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS keywords (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      BIGINT UNSIGNED NOT NULL,
    website_id   BIGINT UNSIGNED NOT NULL,
    keyword      VARCHAR(255) NOT NULL,
    country      CHAR(2) NULL,
    device       ENUM('all','desktop','mobile','tablet') NOT NULL DEFAULT 'all',
    is_active    TINYINT(1) NOT NULL DEFAULT 1,
    last_checked_at TIMESTAMP NULL DEFAULT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                 ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_keywords_site_keyword (website_id, keyword, device),
    KEY idx_keywords_user (user_id),
    CONSTRAINT fk_keywords_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_keywords_website FOREIGN KEY (website_id)
        REFERENCES websites (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. rank_history (Search Console metrics per check)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rank_history (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    keyword_id       BIGINT UNSIGNED NOT NULL,
    clicks           INT UNSIGNED NOT NULL DEFAULT 0,
    impressions      INT UNSIGNED NOT NULL DEFAULT 0,
    ctr              DECIMAL(6,4) NOT NULL DEFAULT 0 COMMENT 'Click-through rate as a fraction, e.g. 0.0525',
    average_position DECIMAL(8,2) NULL COMMENT 'Search Console average position (not live SERP rank)',
    checked_on       DATE NOT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rank_keyword_date (keyword_id, checked_on),
    KEY idx_rank_checked (checked_on),
    CONSTRAINT fk_rank_keyword FOREIGN KEY (keyword_id)
        REFERENCES keywords (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. plans (configurable from admin panel)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS plans (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(100) NOT NULL,
    slug              VARCHAR(120) NOT NULL,
    description       VARCHAR(500) NULL,
    price             DECIMAL(10,2) NOT NULL DEFAULT 0,
    currency          CHAR(3) NOT NULL DEFAULT 'INR',
    billing_period    ENUM('free','month','year','one_time') NOT NULL DEFAULT 'month',
    duration_days     INT NULL COMMENT 'For one-time plans, e.g. Featured = 7',
    max_websites      INT NOT NULL DEFAULT 1,
    max_keywords      INT NOT NULL DEFAULT 0,
    featured_credits  INT NOT NULL DEFAULT 0,
    features          JSON NULL COMMENT 'Array of feature strings shown on pricing cards',
    is_popular        TINYINT(1) NOT NULL DEFAULT 0,
    is_active         TINYINT(1) NOT NULL DEFAULT 1,
    sort_order        INT NOT NULL DEFAULT 0,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                      ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_plans_slug (slug),
    KEY idx_plans_active_sort (is_active, sort_order)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. subscriptions
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS subscriptions (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     BIGINT UNSIGNED NOT NULL,
    plan_id     BIGINT UNSIGNED NOT NULL,
    status      ENUM('active','expired','cancelled','pending') NOT NULL DEFAULT 'pending',
    starts_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ends_at     TIMESTAMP NULL DEFAULT NULL,
    auto_renew  TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_subs_user (user_id),
    KEY idx_subs_status_ends (status, ends_at),
    CONSTRAINT fk_subs_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_subs_plan FOREIGN KEY (plan_id)
        REFERENCES plans (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 10. payments (Razorpay; activated only after server-side verification)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id             BIGINT UNSIGNED NOT NULL,
    plan_id             BIGINT UNSIGNED NULL,
    subscription_id     BIGINT UNSIGNED NULL,
    website_id          BIGINT UNSIGNED NULL COMMENT 'For Featured Promotion purchases: the website to feature',
    gateway             VARCHAR(40) NOT NULL DEFAULT 'razorpay',
    gateway_order_id    VARCHAR(120) NULL,
    gateway_payment_id  VARCHAR(120) NULL,
    gateway_signature   VARCHAR(255) NULL,
    amount              DECIMAL(10,2) NOT NULL,
    currency            CHAR(3) NOT NULL DEFAULT 'INR',
    status              ENUM('created','pending_verification','paid','failed','rejected','refunded') NOT NULL DEFAULT 'created',
    method              VARCHAR(60) NULL COMMENT 'upi / card / netbanking / wallet',
    reference_code      VARCHAR(40) NULL COMMENT 'Unique reference shown to payer (UPI note)',
    utr                 VARCHAR(64) NULL COMMENT 'UPI transaction reference submitted by payer',
    proof_path          VARCHAR(500) NULL COMMENT 'Optional payment screenshot upload',
    admin_note          VARCHAR(1000) NULL COMMENT 'Admin rejection reason shown to payer',
    webhook_payload     JSON NULL,
    paid_at             TIMESTAMP NULL DEFAULT NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payments_gateway_payment (gateway_payment_id),
    UNIQUE KEY uq_payments_gateway_order (gateway_order_id),
    UNIQUE KEY uq_payments_utr (utr),
    UNIQUE KEY uq_payments_reference (reference_code),
    KEY idx_payments_user (user_id),
    KEY idx_payments_status (status),
    KEY idx_payments_website (website_id),
    KEY idx_payments_status_created (status, created_at),
    KEY idx_payments_status_paid (status, paid_at),
    CONSTRAINT fk_payments_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_payments_plan FOREIGN KEY (plan_id)
        REFERENCES plans (id) ON DELETE SET NULL,
    CONSTRAINT fk_payments_subscription FOREIGN KEY (subscription_id)
        REFERENCES subscriptions (id) ON DELETE SET NULL,
    CONSTRAINT fk_payments_website FOREIGN KEY (website_id)
        REFERENCES websites (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 11. reviews (genuine user reviews only; moderated)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     BIGINT UNSIGNED NOT NULL,
    website_id  BIGINT UNSIGNED NULL,
    rating      TINYINT UNSIGNED NOT NULL COMMENT '1-5',
    title       VARCHAR(190) NULL,
    body        TEXT NOT NULL,
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_reviews_website_status (website_id, status),
    KEY idx_reviews_user (user_id),
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_website FOREIGN KEY (website_id)
        REFERENCES websites (id) ON DELETE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 12. blog_categories
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS blog_categories (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    slug        VARCHAR(120) NOT NULL,
    description VARCHAR(500) NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_blog_categories_slug (slug)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 13. blog_posts
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS blog_posts (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    author_id        BIGINT UNSIGNED NULL,
    blog_category_id BIGINT UNSIGNED NULL,
    title            VARCHAR(255) NOT NULL,
    slug             VARCHAR(280) NOT NULL,
    excerpt          VARCHAR(500) NULL,
    body             LONGTEXT NOT NULL,
    featured_image   VARCHAR(500) NULL,
    seo_title        VARCHAR(255) NULL,
    meta_description VARCHAR(320) NULL,
    status           ENUM('draft','published') NOT NULL DEFAULT 'draft',
    published_at     TIMESTAMP NULL DEFAULT NULL,
    views_count      BIGINT UNSIGNED NOT NULL DEFAULT 0,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                     ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_blog_posts_slug (slug),
    KEY idx_blog_status_published (status, published_at),
    CONSTRAINT fk_blog_author FOREIGN KEY (author_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_blog_category FOREIGN KEY (blog_category_id)
        REFERENCES blog_categories (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 14. contact_messages
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS contact_messages (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(190) NOT NULL,
    subject     VARCHAR(190) NOT NULL,
    message     TEXT NOT NULL,
    status      ENUM('unread','read','replied','archived') NOT NULL DEFAULT 'unread',
    ip_address  VARCHAR(45) NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_contact_status (status),
    KEY idx_contact_created (created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 15. admin_logs
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_logs (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id     BIGINT UNSIGNED NULL,
    action       VARCHAR(120) NOT NULL,
    entity_type  VARCHAR(60) NULL,
    entity_id    BIGINT UNSIGNED NULL,
    details      JSON NULL,
    ip_address   VARCHAR(45) NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_admin_logs_admin (admin_id),
    KEY idx_admin_logs_action (action),
    KEY idx_admin_logs_created (created_at),
    CONSTRAINT fk_admin_logs_admin FOREIGN KEY (admin_id)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 16. oauth_connections (Google Search Console OAuth; tokens server-side)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS oauth_connections (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NOT NULL,
    provider        VARCHAR(40) NOT NULL DEFAULT 'google',
    property_url    VARCHAR(500) NULL COMMENT 'Verified Search Console property mapped to website_id',
    website_id      BIGINT UNSIGNED NULL COMMENT 'RankGrow website this property is mapped to',
    access_token    TEXT NULL COMMENT 'AES-256-GCM encrypted when APP_KEY is set (enc:v1: prefix)',
    refresh_token   TEXT NULL COMMENT 'AES-256-GCM encrypted when APP_KEY is set (enc:v1: prefix)',
    token_expires_at TIMESTAMP NULL DEFAULT NULL,
    scopes          VARCHAR(1000) NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_oauth_user_provider_property (user_id, provider, property_url),
    KEY idx_oauth_user (user_id),
    KEY idx_oauth_website (website_id),
    CONSTRAINT fk_oauth_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_oauth_website FOREIGN KEY (website_id)
        REFERENCES websites (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 17. settings (site settings, e.g. UPI QR checkout details)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
    setting_key   VARCHAR(120) NOT NULL PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                  ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
