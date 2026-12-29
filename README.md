# RankGrow

**Get Discovered. Grow Organically.**

RankGrow is a Website Directory + SEO Growth Platform. Users submit their
websites, get listed in relevant categories, analyse their SEO performance,
track keyword performance and purchase premium listing and promotion services.

Built with PHP 8+, MySQL, HTML5, CSS3, JavaScript and Bootstrap 5.
No Composer packages are required to run RankGrow.

---

## Current Status — Phase 5 (Complete, Final)

Phase 5 completes the admin panel, security hardening, performance and
SEO configuration, and production deployment preparation. **All five
phases of the original roadmap are now delivered.**

- **API keys from the admin panel:** go to **Admin → Settings → API
  Keys** to enter the Google PageSpeed API key, Google OAuth client
  ID/secret/redirect URI, and Razorpay key ID/secret/webhook secret —
  no code or server-file editing needed. Saved secrets are masked
  (only the last 4 characters are shown), encrypted at rest when
  `APP_KEY` is set, and never written to logs. A value saved in the
  admin panel **overrides** the matching `.env` value; clearing it in
  the panel falls back to `.env`. Every service (PageSpeed, Search
  Console OAuth, Razorpay) reads through this single configuration.
- **Full admin panel:** dashboard statistics (users, websites by
  status, pending approvals and payments, revenue, audits, keywords),
  user management (search, suspend/activate, promote/demote with
  self and last-admin safeguards; suspended users are logged out
  immediately), website feature/suspend controls, featured listings,
  categories CRUD, plan editing (price, limits, features — validated),
  payments and subscriptions lists, blog CRUD with categories,
  draft/published, SEO fields and featured-image upload, review
  moderation, contact-message inbox, and a searchable audit-log
  viewer. Every action is admin-only, CSRF-protected, confirmed
  where destructive, and recorded in `admin_logs`.
- **Public blog:** published posts are readable at `/blog/{slug}` with
  Article structured data and appear in the sitemap.
- **Security hardening:** strict Content-Security-Policy and security
  headers on every response, no inline event handlers or scripts,
  password policy (8+ characters with a letter and a number),
  per-request re-validation of signed-in users (suspension and role
  changes apply immediately), CSRF on every state-changing form
  (the Razorpay webhook is signature-verified instead).
- **Performance:** paginated directory and admin lists, extra database
  indexes for status/date queries (`database/upgrade-phase5.sql` for
  existing installs), cache-busted CSS/JS URLs, lazy-loaded images,
  immutable cache headers for static assets on Apache.
- **Deployment:** `Dockerfile` plus a ready `docker-compose.yml`
  (app + MySQL, schema/seed auto-imported on first boot, persistent
  volumes for database, uploads and logs).

Phase 4 delivered keyword tracking, Google Search Console OAuth,
pricing checkout and payments, described below. **UPI QR payment is
the primary payment method:**

Phase 4 delivers keyword tracking, Google Search Console OAuth, pricing
checkout and payments. **UPI QR payment is the primary payment method:**
users pay the site owner directly and an admin verifies each payment.
Razorpay is supported as a secondary, optional method when its keys
are configured. Without credentials everything behaves honestly —
clear configuration notices, no fake data, no fake payment activation,
no dead buttons.

- **Keyword tracking** (`/user/keywords`): add keywords for your own
  websites with device/country targeting. Plan limits come from the
  `plans` table: **Free 3, Pro 25, Business 100** tracked keywords
  (admins exempt). The list shows the latest Search Console average
  position with change indicators, clicks, impressions, CTR and last
  checked date; each keyword has a history page with an inline SVG
  trend chart and daily records.
- **Search Console data only:** performance comes exclusively from the
  official Google Search Console API for verified properties connected
  via OAuth (read-only `webmasters.readonly` scope). Average position
  is labelled "Search Console average position" everywhere — it is not
  a live SERP rank. Google results are never scraped. Without a
  connection, keywords can be managed and history is honestly empty.
- **Search Console OAuth** (`/user/search-console`): connect with
  state-protected OAuth, list verified properties, map a property to a
  RankGrow website, unmap or disconnect (with token revocation).
  Tokens are stored server-side and encrypted with AES-256-GCM when
  `APP_KEY` is set; refresh handling is automatic. Sync manually from
  the keywords page or on a schedule with
  `php scripts/sync-search-console.php` (daily cron recommended; safe
  no-op when unconfigured). Each sync pulls the last 28 days of daily
  query metrics.
- **UPI QR checkout (primary):** the admin uploads their UPI QR image,
  UPI ID and payee name in **Admin → Payments → UPI QR Settings**
  (validated image upload, stored under `public/uploads/payment-qr/`).
  Checkout (`/checkout/{plan}`) creates a payment with a unique
  reference code; the payment page shows the QR code, UPI ID, exact
  amount and reference to add as the UPI note. The payer submits the
  UTR / transaction reference and an optional screenshot, and the
  payment becomes **Pending Verification**. Duplicate UTRs are
  rejected (unique in the database). Submission alone never activates
  anything.
- **Admin payment verification** (`/admin/payments`): pending queue
  with payer, plan, amount, reference, UTR and screenshot. The admin
  verifies the UTR and exact amount in their own UPI app, then
  **Approves** (subscription/featured activates immediately) or
  **Rejects** with a reason the payer can see. Every decision is
  written to `admin_logs`. Users see the live status (Awaiting
  Payment / Pending Verification / Paid / Rejected) in
  Subscription & Payments.
- **Subscriptions & featured:** Pro/Business activate for 30 days;
  renewing the same plan extends from the current end date, buying a
  different plan replaces it. Featured Promotion features one approved
  website for 7 days (extends if already featured) with the sponsored
  label. `php scripts/expire-subscriptions.php` tidies expired
  subscriptions/listings daily.
- **Razorpay (secondary, optional):** when `RAZORPAY_KEY_ID` /
  `RAZORPAY_KEY_SECRET` are set, checkout also offers Razorpay.
  Orders are created server-side with the amount from the `plans`
  table (paise); activation requires server-side checkout signature
  verification (`order_id|payment_id` HMAC-SHA256) or a
  signature-verified webhook (`/webhooks/razorpay`,
  `RAZORPAY_WEBHOOK_SECRET`). Webhook handling is idempotent and
  amount-checked. Without keys, Razorpay is shown as not configured
  and cannot activate anything.

Phase 3 delivered the completed user dashboard, the SEO audit engine,
Google PageSpeed Insights integration and SEO reports:

- **SEO audits** (`/user/audits`, login required): owners run audits on
  their own submitted websites (pending, approved or changes-requested)
  from the audits page or the "Run SEO Audit" button in My Websites.
  Checks cover HTTPS, meta title/description presence and length, H1/H2
  headings, image alt coverage, canonical URL, `robots.txt`,
  `sitemap.xml`, mobile viewport, Open Graph tags, response time, HTML
  page size and a broken-link sample. Reports show an internal
  diagnostic score (clearly labelled **not a Google ranking score**),
  passed checks, issues and improvement suggestions. Every audit is
  stored in `seo_audits` with per-website history.
- **SSRF-safe fetching:** all server-side fetching goes through
  `SafeHttpFetcher` — http/https only, no URL credentials, no custom
  ports, DNS resolution with every address required to be public
  (private, loopback, link-local including cloud metadata, CGNAT,
  multicast, reserved and documentation ranges blocked for IPv4 and
  IPv6), connections pinned to a validated IP (anti DNS-rebinding),
  redirects re-validated (maximum 3), timeouts and response-size caps.
- **Google PageSpeed Insights:** when `PAGESPEED_API_KEY` is set in the
  server environment, audit reports include Performance, Accessibility,
  Best Practices and SEO scores plus Core Web Vitals (mobile strategy).
  The key stays server-side and is never exposed to the browser. When
  no key is configured, reports show a clear configuration notice and
  the internal audit still runs — PageSpeed data is never fabricated.
- **Audit rate limits by plan:** Free 5 audits/day (basic, 5-link
  sample), Pro 30/day (detailed, 15-link sample), Business 100/day
  (advanced, 25-link sample). Limits apply once paid subscriptions
  exist; users without a paid subscription are on the Free allowance.
- **Completed dashboard:** overview with real website/audit/keyword
  counts and latest score, latest audits, subscription page (current
  plan, listing/audit/keyword usage, payment history with live payment
  statuses), and account settings (name/email and password change,
  both requiring the current password). There are no dead buttons.

Phase 2 delivered website submission, the directory and admin approval:

- **Website submission** (`/submit-website`, login required): name, URL,
  category, short and detailed descriptions, keywords, contact email and
  an optional logo upload. New submissions start as **Pending Approval**.
- **Validation and spam prevention:** URL normalisation and validation
  (http/https only, local/private addresses and custom ports rejected),
  duplicate-domain detection (including `www.` variants), a honeypot
  field, submission rate limiting, and a description link-stuffing guard.
- **Logo uploads:** PNG, JPEG, WebP or GIF only, verified by real MIME
  type and image header, maximum 8 MB upload (large images, e.g. phone
  screenshots, are downscaled with GD to at most 1200 px and re-encoded), stored
  with a random filename under `public/uploads/logos/` where script
  execution is disabled. SVG is rejected because it can carry scripts.
- **Plan listing limits:** Free 1 website, Pro 5, Business 15 (read from
  the `plans` table; an active subscription plan applies when present).
  Rejected submissions do not occupy a slot.
- **My Websites** (`/user/websites`): owners see every submission with
  its status (Pending Approval, Approved, Rejected, Changes Requested,
  Suspended), the admin reason when applicable, and can edit or delete
  their own submissions. Editing sends the listing back to Pending
  Approval. Users can never view, edit or delete another user's data.
- **Admin approval** (`/admin/websites`): status tabs with counts,
  search by name/domain/owner email, a review page with full submission
  details, and Approve / Reject / Request Changes actions. Rejection and
  change requests require a reason that the owner can see. Every
  decision is written to `admin_logs`. Approval creates an active
  standard listing period; rejection ends it.
- **Directory:** approved listings appear in Explore (keyword search,
  category filter, sort by featured/newest/most viewed/name), category
  counts, homepage featured/recent/popular sections, website detail
  pages with keywords and related websites, and `sitemap.xml`.
  Pending, rejected and changes-requested listings are never public.

Phase 1 delivered the project foundation:

- Modular project structure (config, controllers, models, services,
  middleware, helpers, views, public web root)
- Complete MySQL schema (17 tables including settings) + seed data
  (12 categories, 4 pricing plans, 5 blog categories)
- Premium dark navy + electric blue responsive UI (Bootstrap 5 + Bootstrap Icons)
- Homepage with search, popular categories, featured / recently added /
  popular website sections (real database rows or honest empty states),
  SEO tools introduction, pricing from the database and latest blog section
- Directory browsing: Explore page with keyword search and category filter,
  Categories page, and SEO-friendly website detail pages (`/website/{slug}`)
- Authentication: Register, Log In, Log Out, Forgot Password and
  Reset Password (hashed, expiring tokens), secure password hashing,
  session security and role-based access control (Admin / User)
- User dashboard and Admin dashboard with real database counts,
  listing usage and the latest pending submissions
- Contact page that saves messages to the database (CSRF + rate limiting)
- About, Privacy Policy and Terms pages
- SEO basics: dynamic titles and meta descriptions, canonical URLs,
  Open Graph and Twitter Card tags, breadcrumbs, `robots.txt` and
  `sitemap.xml`
- Security: PDO prepared statements everywhere, CSRF protection on all
  POST forms, XSS output escaping, secure session cookies, rate limiting,
  `.htaccess` protection for non-public folders and the uploads directory

All roadmap phases (1–5) are complete. Remaining work before earning
from RankGrow is operational, not code: deploy it, create the admin
account, upload your UPI QR code, and optionally add API keys in
Admin → Settings → API Keys.

The SEO Tools page links signed-in users straight to the working audit
and keyword tracking tools — there are no dead buttons or fake
functionality.

---

## Requirements

- PHP 8.0 or higher with extensions: `pdo_mysql`, `mbstring`, `json`, `curl` (Phase 3+)
- MySQL 8+ or MariaDB 10.4+
- Apache with `mod_rewrite` (XAMPP / shared hosting), **or** PHP's built-in
  server for local development
- A modern browser

---

## Deployment — Render (Docker) + TiDB Cloud (Recommended, No Local Setup)

You do **not** need to install PHP or MySQL on your own computer, and you
do **not** need to import any SQL by hand: on first boot the container
creates the database, imports the schema and seed data, and creates your
admin account automatically (idempotently — existing data is never
overwritten on later boots).

1. **Create a free TiDB Cloud Starter database** (MySQL-compatible, TLS
   required) at tidbcloud.com. Note the connection **host**, **port**
   (4000), **username**, and generate a **password**. Keep the password
   private; it is entered only in Render's environment settings, never
   in code or chat.
2. **Deploy on Render:** New → Web Service → connect the GitHub repo →
   Runtime: **Docker** (the included `Dockerfile` is detected
   automatically). Render does not provide PHP/MySQL natively, which is
   why the Docker image + external cloud MySQL combination is used.
3. **Set these environment variables** in the Render dashboard
   (Environment tab; never in code):

   | Variable | Value |
   |---|---|
   | `APP_ENV` | `production` |
   | `APP_DEBUG` | `false` |
   | `APP_URL` | Your public URL, e.g. `https://rankgrow.onrender.com` (update it after Render assigns the URL, then redeploy; used for canonical/OG links, sitemap and OAuth redirects) |
   | `APP_KEY` | A long random secret (see `.env.example`). The app runs without it, but OAuth tokens and admin-panel API secrets are then stored unencrypted, so set it in production and do not change it later |
   | `DB_HOST` | TiDB Cloud host |
   | `DB_PORT` | `4000` |
   | `DB_DATABASE` | `rankgrow` (created automatically on first boot) |
   | `DB_USERNAME` | TiDB Cloud username |
   | `DB_PASSWORD` | TiDB Cloud password (enter it yourself in Render) |
   | `DB_SSL` | `true` (TiDB Cloud requires TLS; certificate verified against the system CA bundle) |
   | `ADMIN_NAME` | Your name (first boot only) |
   | `ADMIN_EMAIL` | Your admin login email (first boot only) |
   | `ADMIN_PASSWORD` | Your admin password, minimum 8 characters (first boot only — **remove it from Render after you have logged in**) |

4. **Deploy.** On boot, `docker-entrypoint.sh` runs
   `database/init_cloud.php`: it connects with retries, creates the
   `rankgrow` database, imports `database/schema.sql` (only missing
   tables) and `database/seed.sql` (only when plans are empty), and
   creates the admin account from `ADMIN_*` only if no admin exists.
   If the database is briefly unavailable, Apache still starts and the
   next boot retries initialization.
5. Open your public URL, log in with `ADMIN_EMAIL` / `ADMIN_PASSWORD`,
   open `/admin`, then **delete `ADMIN_PASSWORD` (and optionally
   `ADMIN_NAME` / `ADMIN_EMAIL`) from Render's environment** and let it
   redeploy. Upload your UPI QR under Admin → Payments → UPI QR Settings.
6. Optional API keys (PageSpeed, Google OAuth, Razorpay) can be entered
   later in **Admin → Settings → API Keys**; no redeploy needed.

Alternative hosts: any Docker host works the same way. On PHP shared
hosting/VPS, point the document root to `public/` (or upload to
`public_html`; the root `.htaccess` forwards into `public/`), set the
same environment variables, and run `php database/init_cloud.php` once —
or import `schema.sql` + `seed.sql` manually and create the admin with
`php database/create_admin.php` (still supported).

> Free cloud tiers may sleep after inactivity, so the first request after
> a pause can be slow. Uploaded files and logs on ephemeral filesystems
> may be cleared on redeploy — use persistent storage or object storage
> before accepting real user logo uploads at scale.

---

## Installation — Local (Optional, XAMPP on Windows)

Local setup is completely optional and only for developers who want it.

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**
   from the XAMPP Control Panel.
2. Copy the `rankgrow` folder into `C:\xampp\htdocs\` (or clone it there).
3. Open `http://localhost/phpmyadmin`, go to **Import**, and import in order:
   - `database/schema.sql`
   - `database/seed.sql`
4. In the project root, copy `.env.example` to `.env` and set your values:

   ```ini
   APP_URL=http://localhost/rankgrow/public
   DB_HOST=127.0.0.1
   DB_DATABASE=rankgrow
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   > On XAMPP the default MySQL user is `root` with an empty password.
   > Change this for any non-local environment.

5. Create your admin account from a terminal in the project folder:

   ```bash
   php database/create_admin.php
   ```

   You will be asked for your name, email and password. The password is
   stored only as a secure hash.

6. Open `http://localhost/rankgrow/public` in your browser.
   Register a normal user, log in as admin and open `/admin` to verify.

### Alternative: PHP built-in server (no XAMPP)

With PHP and MySQL/MariaDB installed:

```bash
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql
cp .env.example .env        # then edit DB settings and APP_URL
php database/create_admin.php
php -S localhost:8000 -t public public/index.php
```

Then open `http://localhost:8000`.

> The last argument (`public/index.php`) makes the built-in server route
> clean URLs such as `/explore` and `/login` through the front controller.

---

## Configuration (`.env`)

| Key | Purpose |
|-----|---------|
| `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_TIMEZONE` | Application settings. Set `APP_DEBUG=false` in production. |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL connection. |
| `MAIL_ENABLED`, `MAIL_FROM`, `MAIL_FROM_NAME` | Password-reset email. When `MAIL_ENABLED=false` (local default), reset links are written to `storage/logs/mail.log` for local testing instead of being sent. Enable only when your server can really send mail. |
| `PAGESPEED_API_KEY` | Google PageSpeed Insights API key. Optional: without it, audits run with a configuration notice instead of PageSpeed scores. |
| `AUDIT_ALLOW_PRIVATE_FOR_TESTS` | **Test only — keep `false` in production.** When `true`, audits may fetch localhost/private addresses so automated tests can use a local fixture server. Enabling it in production disables SSRF address blocking. |
| `APP_KEY` | Secret used to encrypt stored Google OAuth tokens (AES-256-GCM). Generate a long random value; changing it later means users must reconnect Search Console. |
| `GOOGLE_OAUTH_CLIENT_ID`, `GOOGLE_OAUTH_CLIENT_SECRET`, `GOOGLE_OAUTH_REDIRECT_URI` | Google Search Console OAuth. Without them, Search Console pages show a configuration notice. |
| `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET` | Optional Razorpay checkout (secondary method). UPI QR payment needs no keys — configure it in Admin → Payments → UPI QR Settings. |

Never commit `.env` to Git. API keys and secrets must stay server-side and
must never appear in frontend code.

### Getting a Google PageSpeed Insights API key

The key is free and no payment card is required:

1. Go to the [Google Cloud Console](https://console.cloud.google.com/)
   and sign in with your Google account.
2. Create a project (top project selector → **New Project**), for
   example `RankGrow`, and select it.
3. Open **APIs & Services → Library**, search for
   **PageSpeed Insights API**, open it and click **Enable**.
4. Open **APIs & Services → Credentials → Create Credentials → API key**.
5. Copy the key. Recommended: click **Edit API key**, restrict it to
   the **PageSpeed Insights API** only, and save.
6. Add the key to your server environment as `PAGESPEED_API_KEY`
   (host dashboard environment variables, or `.env` on your server).
   Never put it in frontend code, Git, or share it publicly.

Audit reports will then include PageSpeed scores automatically. The
free quota is generous for normal audit volumes; if Google returns a
quota error, the report shows that message and still displays the
internal audit results.

### Accepting UPI QR payments (primary method — no API keys)

1. Log in as admin and open **Admin → Payments → UPI QR Settings**.
2. Download your QR code image from your UPI app (Google Pay, PhonePe,
   Paytm, BHIM, etc.) and upload it. Enter the matching **UPI ID** and
   your **payee name**, then save. Checkout is live immediately.
3. When a user pays, they submit the UTR / transaction reference. The
   payment appears in **Admin → Payments** as Pending Verification.
4. **Verify before approving:** open your own UPI app and confirm the
   money arrived — match the UTR, the exact amount and the reference
   note (for example `RG-1A2B3C4D`). Screenshots can be faked; only
   your UPI app / bank statement is proof. This protects you from
   fraud: a submitted UTR alone never activates a plan.
5. Click **Approve & Activate** to activate the subscription/featured
   placement, or **Reject** with a reason if the payment is not found.
   The payer sees the result under Subscription & Payments.

### Connecting Google Search Console (keyword data)

1. In the [Google Cloud Console](https://console.cloud.google.com/),
   create/select your project and enable the **Google Search Console
   API** (APIs & Services → Library).
2. Configure the **OAuth consent screen** (External; add your email as
   a test user while the app is in testing).
3. Create **Credentials → OAuth client ID → Web application**. Add the
   authorised redirect URI exactly:
   `https://your-domain/oauth/google/callback`
   (for local testing: `http://localhost:8000/oauth/google/callback`).
4. Set `GOOGLE_OAUTH_CLIENT_ID`, `GOOGLE_OAUTH_CLIENT_SECRET` and
   `GOOGLE_OAUTH_REDIRECT_URI` in the server environment, plus a long
   random `APP_KEY` so stored tokens are encrypted.
5. Each user then connects from **Keyword Tracking → Search Console**,
   maps a verified property to their website, and syncs. Schedule
   `php scripts/sync-search-console.php` daily for automatic updates.

### Razorpay (optional secondary method)

1. Create an account at [razorpay.com](https://razorpay.com/) and
   complete KYC to accept live payments.
2. Dashboard → **Settings → API Keys** → generate keys; set
   `RAZORPAY_KEY_ID` and `RAZORPAY_KEY_SECRET` in the server
   environment (use test keys first to try the flow).
3. Dashboard → **Settings → Webhooks** → add webhook URL
   `https://your-domain/webhooks/razorpay`, enable the
   `payment.captured`, `payment.failed` and `order.paid` events, and
   set the webhook secret as `RAZORPAY_WEBHOOK_SECRET`.
4. Razorpay then appears as a second option at checkout. Paid plans
   are never activated from frontend success alone — only after
   server-side signature verification or a verified webhook.

---

## Project Structure

```text
rankgrow/
  app/
    config/        Environment loader and configuration
    controllers/   Home, Auth, Page, Dashboard, Admin, Website, SeoAudit, Keyword, SearchConsole, Billing
    models/        Database (PDO), User, Website, Category, Plan, BlogPost, ContactMessage, AdminLog, SeoAudit, Subscription, Keyword, OAuthConnection, Payment, Setting
    services/      MailService, RateLimiter, LogoUploader, SafeHttpFetcher, SeoAuditor, PageSpeedService, GoogleOAuthService, SearchConsoleSync, TokenCipher, RazorpayService, BillingService
    middleware/    AuthMiddleware (login / admin guards)
    helpers/       Escaping, CSRF, flash messages, rendering
    bootstrap.php  Config, secure session, autoloader
  public/          Web root — point your domain here
    assets/css|js|images
    uploads/       User uploads (script execution disabled)
    index.php      Front controller + router (clean URLs)
  admin/  user/    Guarded placeholders; real routes are /admin and /user/dashboard
  views/
    layouts/  pages/  components/
  api/             API notes (GET /api/health)
  database/
    schema.sql     All 17 tables
    seed.sql       Categories, plans, blog categories
    upgrade-phase4.sql  For databases created in Phase 1-3
    upgrade-phase5.sql  Performance indexes for Phase 1-4 databases
    create_admin.php   (manual admin creation)
    init_cloud.php     (automatic first-boot cloud initialization)
  scripts/
    sync-search-console.php   Daily Search Console sync (cron)
    expire-subscriptions.php  Daily expiry tidy-up (cron)
  storage/logs/  storage/reports/
  .env.example
  .htaccess
  README.md
  TESTING.md
```

---

## Plans (seeded, editable in Admin → Plans)

| Plan | Price | Highlights |
|------|-------|------------|
| Free | ₹0 | 1 listing, basic SEO audit, keyword tracking (3 keywords), category listing |
| Pro | ₹299/month | 5 listings, detailed audit, monthly reports, keyword tracking (25 keywords) |
| Business | ₹699/month | 15 listings, advanced reports, keyword tracking (100 keywords), priority support, featured credits |
| Featured Promotion | ₹199/7 days | Homepage featured placement, featured badge, sponsored label |

---

## Production Notes

- Point the domain document root to `public/`. If your host cannot do that,
  the root `.htaccess` forwards requests into `public/` and blocks direct
  access to `app/`, `views/`, `database/`, `storage/` and `.env`.
- Set `APP_ENV=production`, `APP_DEBUG=false`, and use a strong, dedicated
  database user (never root).
- Serve over HTTPS so session cookies are sent with the `Secure` flag.
- Configure real outgoing mail (SMTP) and set `MAIL_ENABLED=true`.
- Set `APP_KEY` so OAuth tokens are encrypted at rest, verify every UPI
  payment in your own UPI app before approving it, and keep backups of
  the database and uploads (including `public/uploads/payment-qr/`).
- Note: Render does not run PHP/MySQL natively, so use the included
  `Dockerfile` (Docker runtime) plus an external cloud MySQL database,
  as described in the deployment section above.

### Cron jobs (recommended)

Run these once a day (hosting cron panel, or Render Cron Job / any
scheduler that can run a command):

```
php scripts/sync-search-console.php     # pull Search Console keyword data
php scripts/expire-subscriptions.php    # expire subscriptions/featured
```

Both are safe no-ops when there is nothing to do or the relevant API
keys are not configured yet.

### Backups

Back up two things regularly (weekly at minimum, daily once payments
start):

1. **Database** — export with phpMyAdmin, or
   `mysqldump -u USER -p rankgrow > rankgrow-backup.sql`.
2. **Uploads** — the whole `public/uploads/` folder (logos, your UPI
   QR image, payment screenshots, blog images).

Keep copies outside the hosting account (your computer or cloud
drive). On hosts with ephemeral filesystems (for example Render free
tier), uploaded files can disappear on restart/redeploy — use a
persistent disk/volume or PHP hosting with permanent storage.

### Go-live checklist

1. Deploy the code (Render Docker + external MySQL, docker-compose on
   a VPS, or PHP hosting) and point the domain at `public/`.
2. Set the production environment variables listed in the deployment
   section above (`APP_ENV=production`, `APP_DEBUG=false`, real
   `APP_URL`, `APP_KEY`, `DB_*` including `DB_SSL=true` for TiDB Cloud,
   and first-boot `ADMIN_*`).
3. Deploy: the Docker entrypoint runs `database/init_cloud.php`, which
   creates the database, schema, seed data and first admin
   automatically. (Manual alternative: import `schema.sql` +
   `seed.sql`, then `php database/create_admin.php`.)
4. Log in as admin, then remove `ADMIN_PASSWORD` from the environment.
5. Log in as admin → **Admin → Payments → UPI QR Settings**: upload
   your own UPI QR image, UPI ID and payee name.
6. Optional: **Admin → Settings → API Keys** — add the PageSpeed key
   (SEO audit scores), Google OAuth client (Search Console keyword
   data) and Razorpay keys (card payments). UPI checkout works
   without any of them.
7. Add the two daily cron jobs above.
8. Test one full purchase yourself with a small plan before inviting
   customers: pay by UPI, submit the UTR, approve it in
   Admin → Payments, and confirm the subscription activates.

---

## Honesty Rules Built Into RankGrow

- No fake testimonials, reviews, listings or statistics.
- SEO scores are internal diagnostic scores — not Google ranking scores,
  and rankings are never guaranteed.
- Search Console average position is reported as Google defines it; it is
  not a live search-result rank. Google results are never scraped.
- Paid links use `rel="sponsored"`; user-generated links use
  `rel="ugc nofollow"` where appropriate.
