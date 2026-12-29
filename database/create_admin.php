<?php
declare(strict_types=1);

/**
 * Create (or promote) a RankGrow admin account from the command line.
 *
 * Usage:
 *   php database/create_admin.php
 *   php database/create_admin.php "Your Name" you@example.com
 *
 * The password is asked interactively and is never stored in plain text.
 * Run this once after importing schema.sql and seed.sql.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Models\Database;
use App\Models\User;

if (!Database::isAvailable()) {
    fwrite(STDERR, "Database connection failed. Check your .env settings and import database/schema.sql first.\n");
    exit(1);
}

$name = $argv[1] ?? null;
$email = $argv[2] ?? null;

if (!$name) {
    echo 'Admin full name: ';
    $name = trim((string) fgets(STDIN));
}
if (!$email) {
    echo 'Admin email address: ';
    $email = trim((string) fgets(STDIN));
}
if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Please provide a valid name and email address.\n");
    exit(1);
}

echo 'Admin password (minimum 8 characters, input is visible in this terminal): ';
$password = trim((string) fgets(STDIN));
echo 'Confirm password: ';
$confirm = trim((string) fgets(STDIN));

if (mb_strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters long.\n");
    exit(1);
}
if ($password !== $confirm) {
    fwrite(STDERR, "Passwords do not match.\n");
    exit(1);
}

$existing = User::findByEmail($email);
if ($existing) {
    Database::execute(
        "UPDATE users SET name = :name, role = 'admin', status = 'active',
                password_hash = :hash WHERE id = :id",
        ['name' => $name, 'hash' => password_hash($password, PASSWORD_DEFAULT),
         'id' => $existing['id']]
    );
    echo "Existing account {$email} has been promoted to admin and its password updated.\n";
    exit(0);
}

$id = User::create($name, $email, $password, 'admin');
if (!$id) {
    fwrite(STDERR, "Could not create the admin account.\n");
    exit(1);
}
echo "Admin account created successfully for {$email}. You can now log in and open /admin.\n";
