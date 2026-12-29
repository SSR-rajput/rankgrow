<?php
declare(strict_types=1);

/**
 * Sync Google Search Console keyword data for every mapped property.
 *
 * Usage (run daily from cron / scheduled task):
 *   php scripts/sync-search-console.php
 *
 * Safe no-op when Google OAuth is not configured or no property is
 * mapped yet. Data comes only from the official Search Console API.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Models\Database;
use App\Services\SearchConsoleSync;

if (!Database::isAvailable()) {
    fwrite(STDERR, "Database connection failed. Check your .env settings.\n");
    exit(1);
}

$result = SearchConsoleSync::syncAll();
echo $result['message'] . PHP_EOL;
exit($result['ok'] ? 0 : 1);
