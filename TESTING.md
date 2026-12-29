# RankGrow — Phase 1 Testing Report

Tested on 29 December 2026 in a Linux environment with:

- **PHP 8.4.23** (CLI, with `pdo_mysql`, `mbstring`, `curl`, `json`, `session`)
- **MariaDB 11.4.5** (MySQL-compatible) on a local test port
- PHP built-in server: `php -S localhost:8099 -t public public/index.php`
- Automated HTTP checks (Python `urllib` with cookie handling) plus direct
  database queries

No local setup is required on the owner's computer; all testing was done
server-side before delivery.

## Results

### 1. Syntax check

- `php -l` on all **48 PHP files** — **all passed**, no syntax errors.

### 2. Database

- `database/schema.sql` imported successfully — all **16 tables** created:
  `users`, `websites`, `categories`, `listings`, `seo_audits`, `keywords`,
  `rank_history`, `subscriptions`, `plans`, `payments`, `reviews`,
  `blog_posts`, `blog_categories`, `contact_messages`, `admin_logs`,
  `oauth_connections`.
- `database/seed.sql` imported successfully — **12 categories**,
  **4 plans** (Free ₹0, Pro ₹299/month, Business ₹699/month,
  Featured Promotion ₹199 one-time) and **5 blog categories** verified
  by SQL queries.
- `php database/create_admin.php` created an admin account with a hashed
  password (verified in the `users` table, role `admin`).

### 3. Automated HTTP flow checks — 36/36 passed

Public pages (HTTP 200 with expected professional English content):
`/`, `/explore`, `/categories`, `/submit-website`, `/seo-tools`,
`/pricing`, `/blog`, `/about`, `/contact`, `/login`, `/register`,
`/forgot-password`, `/privacy-policy`, `/terms`, `/robots.txt`,
`/sitemap.xml`.

Verified behaviour:

- Pricing page shows the seeded plans with ₹299 / ₹699 / ₹199.
- Explore keyword search + category filter renders correctly.
- Unknown route and unknown website slug return a real **404** page.
- Guests are redirected from `/user/dashboard` and `/admin` to `/login`.
- Registration creates the account and lands on the user dashboard.
- A normal user opening `/admin` is blocked and redirected to the
  user dashboard with a permission message.
- Contact form submission is saved to `contact_messages` (verified by SQL)
  and shows a success message.
- Logout returns to the homepage; the dashboard then requires login again.
- Duplicate-email registration is rejected with a clear message.
- Wrong password is rejected; correct password logs in.
- A POST without a CSRF token is rejected.
- Forgot-password creates a hashed, expiring reset token (verified in the
  `users` table) and shows the generic anti-enumeration success message.
- Admin login lands on `/admin` with real database counts.

### 4. Password reset end-to-end

- Reset link taken from `storage/logs/mail.log` (local mode,
  `MAIL_ENABLED=false`) opened the "Choose a New Password" page.
- Submitting a new password succeeded; login with the new password worked.
- Reusing the same reset link afterwards showed
  "Link Invalid or Expired".

### 5. Static assets and health endpoint

- `GET /assets/css/app.css` → 200, `GET /assets/js/app.js` → 200.
- `GET /api/health` → `{"status":"ok","database":"connected",...}`.

## Bugs Found and Fixed During Testing

1. **Bootstrap order bug** — `config()` was called before the helpers file
   was loaded. Fixed by loading helpers first.
2. **PDO named-parameter reuse** — the directory search reused `:q` three
   times, which fails with emulated prepares off (`HY093`). Fixed with
   distinct placeholders (`:q1`, `:q2`, `:q3`).
3. **Static files under the PHP built-in server** — CSS/JS returned 404
   because the router script intercepted them. Fixed by returning `false`
   for existing files when running under `cli-server`.

All checks were re-run after the fixes on a fresh database: **36/36 passed**.

## Not Tested Here (Honest Limits)

- **Apache / `.htaccess` behaviour** — no Apache in the test environment.
  The rewrite and protection rules follow standard practice and must be
  verified once on the real host (open the homepage, `/login`, and confirm
  `/.env` and `/app/` are not web-accessible).
- **Dockerfile build** — no Docker in the test environment. The image is
  based on the official `php:8.3-apache` image; verify on first Render deploy.
- **Real email delivery** — tested in local log mode only. Production needs
  working SMTP/`mail()` and `MAIL_ENABLED=true`.
- **Browser visual check** — pages were verified over HTTP (status, content,
  forms, redirects). Final visual polish should be confirmed in a real
  browser on desktop and mobile after deployment.
- PageSpeed API, Search Console OAuth and Razorpay are Phase 3–4 and were
  not tested; no credentials were available and none were faked.

---

# RankGrow — Phase 2 Testing Report

Tested on 29 December 2026 with the same server-side setup as Phase 1
(PHP 8.4.23, MariaDB 11.4.5, PHP built-in server, automated HTTP checks
with cookie handling and multipart uploads, plus direct SQL queries).
No local setup is required on the owner's computer.

## Results

### 1. Syntax check

- `php -l` on all **56 PHP files** — **all passed**, no syntax errors.

### 2. Automated HTTP flow checks — 54/54 passed

Access control:

- Guests are redirected to `/login` from `/submit-website`,
  `/user/websites` and `/admin/websites`; a guest POST to
  `/submit-website` creates nothing.
- A normal user opening `/admin/websites` is blocked.
- User isolation: another user's edit page and delete action both
  return **404** (same response as a missing submission).

Submission validation:

- Invalid URL, `javascript:` URL, private-IP URL (`127.0.0.1`) and
  `localhost` URL are all rejected with clear English messages.
- Too-short description rejected; honeypot-filled submission rejected.
- Fake logo (PHP code named `.png`) rejected by MIME/image verification.
- Oversized logo (> 2 MB) rejected.
- Duplicate domain rejected, including the `www.` variant, from a
  different account.
- CSRF-less submission rejected.

Happy path and approval workflow:

- Valid submission with a real PNG logo → **Pending Approval** under
  My Websites; logo stored with a random filename and served publicly.
- Pending listing is absent from Explore and its detail page is 404.
- Free-plan limit: a second active submission is blocked with a
  listing-limit message (Free = 1 from the `plans` table).
- Admin pending queue and review page show the submission and owner.
- Request Changes without a reason is rejected; with a reason it is
  saved and the owner sees the status and reason under My Websites.
- Owner edit resubmits to Pending Approval.
- Admin Approve publishes the listing: visible in Explore (search,
  category filter, sort), homepage recent section, detail page with
  keywords, and `sitemap.xml`; owner sees Approved + View Listing.
- Editing an approved listing sends it back to Pending Approval and
  its public detail page returns 404 again.
- Admin Reject with a reason is saved; the owner sees Rejected + reason.
- After rejection the plan slot is freed and a new submission succeeds.
- Owner can delete their own submission.
- XSS check: a `<script>` website name is escaped in the admin queue.
- Phase 1 regression spot-checks: public pages, pricing values,
  contact form save, forgot-password, 404 page and static CSS all pass.

### 3. Database verification (SQL)

- `websites` rows carry the correct status transitions and random
  logo path (`/uploads/logos/<random>.png`).
- `admin_logs` contains `website.changes_requested`,
  `website.approved` and `website.rejected` entries for the review.
- `listings` contains the standard listing period created on approval,
  cancelled after rejection.

## Bugs Found and Fixed During Testing

- No product bugs were found in the Phase 2 code during this run.
  The first test run failed because the test script omitted the
  `agree_terms` registration field; the script was corrected, the
  database was reset, and the full suite passed **54/54** on a fresh
  database.

## Not Tested Here (Honest Limits)

- **Apache / `.htaccess` behaviour**, including the uploads
  script-execution block — no Apache in the test environment; verify
  once on the real host.
- **Dockerfile build** — no Docker in the test environment; verify on
  first Render deploy. Logo uploads on Render's ephemeral filesystem
  can be lost on redeploy; use persistent/object storage in production.
- **Real email delivery** — owners currently see review decisions
  under My Websites; email notifications are not sent in Phase 2.
- **Browser visual check** — verified over HTTP (status, content,
  forms, redirects, uploads). Confirm final visual polish in a real
  browser on desktop and mobile after deployment.
- Paid plan upgrades, PageSpeed API and Search Console OAuth remain
  Phase 3–4; no credentials were available and none were faked.

---

# RankGrow — Phase 3 Testing Report

Tested on 29 December 2026 with the same server-side setup as Phases 1-2
(PHP 8.4 CLI with `pdo_mysql`, `curl`, `dom`, `mbstring`; MariaDB 11.4.5;
PHP built-in server; automated HTTP checks with cookie handling, plus
direct SQL queries). No local setup is required on the owner's computer.

Audit fetching was tested against a local fixture website (good page,
bad page, HTTP 500 page, robots.txt, sitemap.xml, broken link, redirect)
using the test-only `AUDIT_ALLOW_PRIVATE_FOR_TESTS=true` override in the
throwaway test copy. The override defaults to OFF, is documented as
test-only in the README/`.env.example`, and the SSRF guard itself was
unit-tested with the override OFF. Fixture websites were inserted
directly in the test database because the submission form rightly
rejects localhost URLs.

## Results

### 1. Syntax check

- `php -l` on all **67 PHP files** — **all passed**, no syntax errors.

### 2. Unit checks — 59/59 passed

SSRF guard (override OFF):

- Public IPv4/IPv6 addresses accepted; loopback, private, link-local
  (including `169.254.169.254`), CGNAT, multicast, reserved,
  documentation ranges, IPv6 loopback/ULA/link-local/multicast and
  IPv4-mapped private addresses all blocked.
- URL validation blocks `127.0.0.1`, `localhost`, custom ports,
  `javascript:`, URL credentials and `[::1]`; a normal public URL is
  accepted and normalised.
- Fetching loopback and the cloud metadata address is refused before
  any network request.

Audit checker (fixture HTML):

- A well-built page scores 90+ with no failed checks or suggestions.
- A poor page (HTTP, missing description/H1/viewport, no alt text,
  broken link, slow, oversized) scores under 40 and fails the expected
  checks with suggestions.
- Link extraction resolves relative URLs, strips fragments, skips
  anchors/mailto and de-duplicates.

PageSpeed:

- Without an API key the service reports "not configured" (no fake data).
- The response parser was verified against a fixture PageSpeed v5 JSON
  response: category scores, lab Core Web Vitals and real-user field
  metrics parse correctly; malformed responses are rejected.

### 3. Automated HTTP flow checks — 55/55 passed

Access control and isolation:

- Guests are redirected to `/login` from `/user/audits`,
  `/user/settings`, `/user/subscription` and `/user/keywords`.
- Another user auditing or viewing someone else's website/report
  receives **404** in both cases.
- A CSRF-less audit POST creates no audit row.
- Rejected websites cannot be audited and do not appear in the
  run-audit list.

Audit flow (against the fixture website):

- The audits page shows the plan allowance (Free: 5/day) and the
  PageSpeed configuration notice (no key in the test environment).
- Auditing the good fixture page completes with a high score; the
  report shows passed checks, the "not a Google ranking score"
  disclaimer and the PageSpeed notice; the row is stored `completed`
  with JSON checks in `seo_audits`.
- Auditing the bad fixture page completes with a low score; the report
  lists issues (including the broken link) and improvement suggestions.
- Auditing an HTTP 500 page stores a `failed` audit with a clear error
  message on the report page.
- Per-website history filtering and the dashboard audit count, latest
  score and latest-audits list all reflect the stored audits.
- Rate limit: after 5 audits in 24 hours on the Free plan, the next
  audit is blocked with a clear plan-limit message.
- A redirecting fixture URL is followed (with re-validation) to the
  final page.

Dashboard completion:

- Subscription page shows the Free plan, listing/audit usage, honest
  "no payments yet" history and the Phase 4 checkout note.
- Keyword tracking page explains the Phase 4 Search Console flow.
- Account settings: wrong current password is rejected (nothing saved),
  another account's email is rejected, a valid name/email change saves.
- Password change: wrong current password and mismatched confirmation
  are rejected; a valid change succeeds, the old password stops
  working and the new password logs in.
- Regression spot-checks: home, Explore, pricing and the updated SEO
  Tools page ("Available now") all return 200.

## Bugs Found and Fixed During Testing

1. **`inet_ntop()` argument error** — the IPv4-mapped IPv6 check passed
   two arguments; PHP's `inet_ntop()` takes only the packed address.
   Caught by the SSRF unit tests (`::1` case) and fixed.
2. One HTTP test assertion was corrected (the run-audit dropdown
   legitimately lists all auditable website names on the history page);
   the product behaviour was correct and the full suite then passed
   **55/55** on a fresh database.

## Not Tested Here (Honest Limits)

- **Live PageSpeed API call** — no API key was available, so the real
  Google endpoint was not called. The parser is fixture-tested and the
  no-key configuration notice is verified end to end. Verify once with a
  real key (README: "Getting a Google PageSpeed Insights API key").
- **Auditing a real public website** — fetching was verified against the
  local fixture with the test override, and the SSRF guard was verified
  with the override off. The first production audit of a real site
  should be eyeballed once (some sites block automated user agents).
- **Apache / `.htaccess` behaviour** and **Dockerfile build** — as in
  earlier phases; verify on the real host / first Render deploy.
- **Real email delivery** and **browser visual check** — as in earlier
  phases; confirm final visual polish in a real browser after deployment.
- Paid-plan audit allowances (Pro/Business) are implemented from the
  plan slug but cannot be exercised end to end until Phase 4 payments
  create subscriptions. Search Console OAuth and Razorpay remain
  Phase 4; no credentials were available and none were faked.

---

# RankGrow — Phase 4 Testing Report

Tested on 29 December 2026 with static PHP 8.4.13 (`pdo_mysql`,
`curl`, `openssl`, `mbstring`, `fileinfo`) and MariaDB 11.4.5 on a
local test port, PHP built-in server, automated HTTP checks (Python
`urllib` with cookie handling and multipart uploads), direct database
queries and service-level fixture tests. No real Google or Razorpay
credentials were available, so no live Google/Razorpay calls were made
and no data was faked.

## Results

### 1. Syntax check

- `php -l` on all **86 PHP files** (app, public, views, scripts,
  database) — **all passed**.

### 2. Database

- Fresh `schema.sql` + `seed.sql` import: **17 tables** (new
  `settings` table; `payments` gained `website_id`, `reference_code`,
  unique `utr`, `proof_path`, `admin_note` and the
  `pending_verification` / `rejected` statuses; `oauth_connections`
  gained `website_id`). Plan keyword limits verified: Free 3,
  Pro 25, Business 100. `database/upgrade-phase4.sql` is provided for
  Phase 1–3 databases.

### 3. Unit tests — 31/31 passed

- Razorpay checkout signature: valid accepted; invalid, wrong-order
  and empty signatures rejected. Webhook signature: valid accepted;
  tampered body and wrong secret rejected. Unconfigured Razorpay and
  webhook correctly report "not configured".
- Token cipher (AES-256-GCM with `APP_KEY`): encrypt/decrypt
  roundtrip, `enc:v1:` prefix, plaintext hidden, tampered ciphertext
  rejected, legacy plaintext still readable, null/empty handled.
- Google OAuth: unconfigured state detected; authorization URL carries
  state, read-only `webmasters.readonly` scope, offline access,
  consent prompt and `response_type=code` (also verified with test
  client credentials in the environment).
- Parsers: token response (with/without refresh token, error and
  null rejected), Search Console properties list, and Search Console
  analytics rows (date/query/clicks/impressions/CTR/position;
  malformed rows skipped).

### 4. Automated HTTP flow checks — 68/68 passed

Access control and isolation:

- Guests are redirected to `/login` from `/user/keywords`,
  `/user/search-console`, `/checkout/pro`, `/admin/payments` and
  `/admin/payment-settings`; a normal user is blocked from both admin
  payment pages.
- Another user viewing/deleting someone else's keyword, adding a
  keyword to someone else's website, or viewing someone else's UPI
  payment page receives **404** / no change.
- A CSRF-less keyword POST creates nothing.

Keyword tracking (no Google credentials configured):

- Keywords page shows the Search Console configuration notice and the
  Free plan usage (3 keyword limit); 3 keywords add successfully, the
  4th is blocked with a plan-limit message, duplicates (case-insensitive)
  are rejected, delete works.
- Keyword list shows honest "No data yet"; history page shows the
  honest empty state; manual sync returns the not-configured message
  and changes nothing; the Search Console page shows the configuration
  notice with the required environment variable names.
- With seeded `rank_history` fixture rows, the list shows average
  position with a change indicator and the history page renders the
  inline SVG trend chart plus daily records.

UPI QR checkout (primary method):

- Before admin setup, checkout shows the configuration notice and
  starting UPI or Razorpay checkout creates **no payment and no
  subscription**.
- Admin UPI settings: fake (non-image) QR upload rejected, invalid
  UPI ID rejected, valid QR PNG + UPI ID + payee name saved
  (`/uploads/payment-qr/…`).
- Pro checkout creates a payment with a unique reference; the UPI
  page shows the QR image, UPI ID, payee name, exact ₹299 amount and
  reference. Status starts `created` with no subscription.
- Invalid UTR format rejected; valid UTR + screenshot upload moves
  the payment to `pending_verification`, stores the screenshot under
  `/uploads/payment-proofs/`, and **does not activate anything**. The
  user sees "Pending Verification" in Subscription & Payments.
- Duplicate UTR from another user is rejected; each UTR works once.
- Admin queue shows payer, plan, amount, reference, UTR, screenshot
  and the verify-in-your-UPI-app fraud caution. Rejecting with a
  reason marks the payment `rejected`, activates nothing, and the
  payer sees the reason. Approving marks it `paid`, activates the Pro
  subscription (~30 days), writes an `admin_logs` entry, and
  re-approving is idempotent (no double extension). The keyword limit
  then shows Pro's 25.
- Featured Promotion: checkout lists only approved websites, amount
  ₹199; after UTR submission + admin approval the website is featured
  with a future `featured_until`, an active featured `listings` row
  exists, and the homepage shows it.

Razorpay (secondary, no keys in the main suite):

- Checkout shows Razorpay as not configured; no payment or
  subscription is created through it.
- `POST /webhooks/razorpay` without a configured webhook secret
  returns **503**.

Regression: home, Explore, pricing (with Buy/checkout links),
SEO Tools, dashboard and subscription pages all return 200.

### 5. Service fixture tests — 16/16 passed

- Simulated verified Razorpay payment (signature computed in the
  test): invalid signature activates nothing; valid signature
  activates a Pro subscription for ~30 days.
- Webhook replay of the same payment is idempotent (end date
  unchanged).
- Renewal of the same plan extends by ~30 days; upgrading to Business
  replaces Pro and raises the keyword limit to 100.
- Featured/subscription expiry: `expireDue()` clears the featured
  flag, expires the featured listing and the subscription, the plan
  falls back to Free, and a second run changes nothing.
- A rejected payment cannot be activated afterwards.
- CLI scripts: `scripts/sync-search-console.php` is a safe no-op
  (exit 0) when Google is unconfigured;
  `scripts/expire-subscriptions.php` runs cleanly.

### 6. Webhook HTTP checks (test webhook secret in environment)

- Bad signature → **400**, payment untouched.
- Correctly signed `payment.captured` → **200**, payment `paid`,
  subscription active; replaying the identical webhook → **200** with
  the subscription end date unchanged (idempotent).
- Amount-mismatched captured event → **200** ignored, payment stays
  `created`. `payment.failed` → payment marked `failed`.

## Bugs Found and Fixed During Testing

1. Three HTTP assertions were corrected (table-header markup, alert
   wording and whitespace in the plan-usage line); product behaviour
   was correct and the full suite then passed **68/68** on a fresh
   database.
2. `scripts/sync-search-console.php` exited non-zero when Google was
   unconfigured; it is now a safe no-op (exit 0) so daily cron does
   not raise false alarms before credentials are added.

## Not Tested Here (Honest Limits)

- **Live Google OAuth / Search Console API calls** — no Google
  credentials were available. The authorization URL, state handling,
  token/property/analytics parsers, encryption and sync logic are
  tested; the real consent screen, property list and data pull must
  be verified once with real credentials (README: "Connecting Google
  Search Console").
- **Live Razorpay order creation / checkout** — no Razorpay keys were
  available. Signature verification, webhook handling (including
  replay and amount mismatch) and activation are tested with fixture
  secrets; a test-mode Razorpay purchase should be run once keys are
  added. UPI QR checkout, the primary method, is fully tested end to
  end.
- **Apache / `.htaccess` behaviour** (including upload script
  blocking), **Dockerfile build**, **real email delivery** and
  **browser visual check** — as in earlier phases; verify on the real
  host after deployment.
- Uploaded QR/proof images on ephemeral filesystems (for example
  Render free tier) can be lost on redeploy — use persistent or
  object storage in production.

---

# RankGrow — Phase 5 Testing Report (Final)

Test environment: static PHP 8.4.13 binary + MariaDB 11.4.5, fresh
database imported from `database/schema.sql` + `database/seed.sql`
(17 tables), PHP built-in server, app timezone Asia/Kolkata against a
UTC database server (this combination exposed a real bug, below).

## Results

### 1. Syntax check
- `php -l` passed on all **106 PHP files**.

### 2. Automated HTTP suite — 78/78 passed
- Public pages, security headers (CSP with frame-ancestors, nosniff,
  X-Frame-Options, Referrer-Policy, Permissions-Policy), home JSON-LD,
  cache-busted asset URLs, explore pagination text, sitemap, robots
  (admin disallowed), 404 handling, guest blocked from admin/settings.
- Password policy: password without a number rejected; valid
  registration and dashboard work; non-admin blocked from admin.
- Submission → admin approve → public explore; feature/unfeature,
  suspend (hidden from explore), unsuspend back to approved.
- **API keys (Admin → Settings):** env source shown with masked last 4
  and never the full secret; saving admin keys switches source to
  "saved in admin panel", secrets stay masked, non-secret key ID is
  shown, stored value is encrypted (not plaintext), admin log records
  field names only; CSRF-less POST rejected; non-admin blocked;
  clearing a key restores the `.env` fallback; invalid OAuth redirect
  URI rejected.
- Users: search, details, suspend (live session blocked immediately),
  activate, promote/demote, cannot demote or suspend self.
- Categories CRUD with duplicate-slug rejection; plan price edit
  reflected on the public pricing page, negative price rejected.
- Blog: create with auto slug, public `/blog/{slug}` page with Article
  structured data, sitemap includes the post, draft returns 404,
  delete works.
- Contact messages: saved, XSS payload escaped in admin list, read
  marking, replied status, delete.
- Reviews moderation (SQL fixture row): list, approve, delete.
- Audit-log search, subscriptions, payments and plans pages.
- Re-login after suspension; demoted user stays non-admin.

### 3. Unit suite — 15/15 passed
- `ApiConfig`: env fallback, admin override, source reporting, masked
  display, clear-restores-env, short secrets fully masked.
- `PageSpeedService`, `RazorpayService` and `GoogleOAuthService` all
  pick up admin-panel keys (configured state, Razorpay key ID, OAuth
  authorization URL carries the admin client ID) and become
  unconfigured again after clearing.

### 4. Regression spot-checks — 9/9 passed
- SEO tools and audit pages, IDOR blocked for non-owner audit access,
  keyword creation within plan limits, UPI QR settings save (with QR
  image upload), checkout shows UPI, UPI payment created at the
  admin-edited plan price (₹349), nothing auto-activated.

### 5. Security audit (code review + greps)
- 51 POST routes; every state-changing form verifies CSRF except the
  Razorpay webhook, which verifies the HMAC signature instead.
- No raw unescaped variable output found in views; no SQL string
  concatenation with variables (prepared statements only, integer
  casts for LIMIT/OFFSET).
- Every admin controller method requires admin (directly or via the
  shared review guard); destructive actions use confirmation prompts.
- No inline event handlers or inline scripts remain; the Razorpay
  checkout and copy-to-clipboard behaviour moved to `app.js` so the
  CSP needs no `script-src 'unsafe-inline'`.
- Upload validation (MIME + image header, size/dimension caps, random
  filenames, SVG rejected) now also covers blog featured images.

### 6. Performance notes (honest measurements)
- Own assets are small: `app.css` ≈ 12 KB, `app.js` ≈ 4 KB
  (uncompressed); Bootstrap loads from CDN. No minification build step
  is used; Apache sends gzip (mod_deflate) and immutable cache headers
  for static assets, and asset URLs are versioned by file time.
- Explore and all admin lists are paginated; new composite indexes
  cover status/date and status/views queries.
- Images use `loading="lazy"` in directory, blog and admin lists.

## Bugs Found and Fixed During Testing

1. **Timezone bug (real):** blog `published_at` is written in app time
   (Asia/Kolkata) but compared with the database server's `NOW()`
   (UTC), so a freshly published post stayed invisible for 5.5 hours.
   Fixed by comparing against app-local time in `BlogPost` and in
   `BillingService::expireDue()` (same class of bug for subscription
   and featured expiry).

## Not Tested Here (Honest Limits)

- Live Google PageSpeed, Search Console OAuth and Razorpay calls —
  no real credentials were available; configuration, masking,
  override and unconfigured behaviour are tested, live API responses
  are not.
- Apache `.htaccess` behaviour and the Docker image build (no Docker
  in the test environment); `docker-compose.yml` is provided for
  review and first-boot import.
- Real email delivery (password reset mail) and a visual browser
  check of the new admin screens.
- Persistent upload storage on ephemeral hosts remains an operational
  requirement, documented in the README go-live checklist.

## Cloud deploy preparation (Render Docker + TiDB Cloud)

- `DB_SSL=true` support in `Database` and `database/init_cloud.php`
  (PDO `MYSQL_ATTR_SSL_CA` against the system CA bundle,
  `ca-certificates` added to the Docker image; local non-SSL unchanged).
- `database/init_cloud.php` + `docker-entrypoint.sh`: idempotent
  first-boot initialization (create database, schema only when tables
  are missing, seed only when plans are empty, first admin from
  `ADMIN_*` env only when no admin exists; connection retries, Apache
  still starts if the database is unavailable).
- `render.yaml` Blueprint: one free Docker web service (`rankgrow`,
  Singapore), secrets as `sync: false`.
- Verified with static PHP 8.3.13: `php -l` on all 107 PHP files passed;
  entrypoint shell syntax OK; SQL statement splitter produces exactly
  21 schema statements (17 CREATE TABLE) and 4 seed statements;
  init against an unreachable database retries then exits non-zero
  without hanging; `Database::isAvailable()` fails gracefully with
  `DB_SSL` both off and on; `render.yaml` parses as valid YAML with
  secrets unvalued.
- Not verified locally: live TiDB Cloud connection and full init
  idempotency against a real MySQL/TiDB server (no MySQL server was
  available in the test environment); Docker image build.
