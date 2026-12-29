<?php
declare(strict_types=1);

/**
 * Expire subscriptions, featured listings and featured flags whose
 * end date has passed.
 *
 * Usage (run daily from cron / scheduled task):
 *   php scripts/expire-subscriptions.php
 *
 * Safe to run repeatedly. Plan limits already ignore expired rows at
 * read time; this keeps stored statuses tidy for reporting.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Models\Database;
use App\Services\BillingService;

if (!Database::isAvailable()) {
    fwrite(STDERR, "Database connection failed. Check your .env settings.\n");
    exit(1);
}

$result = BillingService::expireDue();
echo 'Expired subscriptions: ' . $result['subscriptions'] . PHP_EOL;
echo 'Expired featured listings: ' . $result['listings'] . PHP_EOL;
echo 'Featured flags cleared: ' . $result['websites'] . PHP_EOL;
exit(0);
