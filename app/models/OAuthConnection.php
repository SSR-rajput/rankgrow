<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\TokenCipher;

/**
 * Google Search Console OAuth connections (Phase 4).
 *
 * One row per mapped property (property_url + website_id). The first row
 * created by the OAuth callback has no property yet; mapping a property
 * to a website fills it in, and mapping more properties copies the
 * tokens into additional rows. Tokens are encrypted at rest with
 * APP_KEY (see TokenCipher) and are never sent to the browser.
 */
final class OAuthConnection
{
    /** All connection rows for a user (tokens are NOT decrypted here). */
    public static function forUser(int $userId): array
    {
        return Database::select(
            'SELECT oc.id, oc.user_id, oc.provider, oc.property_url, oc.website_id,
                    oc.token_expires_at, oc.scopes, oc.created_at, oc.updated_at,
                    w.name AS website_name, w.slug AS website_slug
             FROM oauth_connections oc
             LEFT JOIN websites w ON w.id = oc.website_id
             WHERE oc.user_id = :uid AND oc.provider = :provider
             ORDER BY oc.id ASC',
            ['uid' => $userId, 'provider' => 'google']
        );
    }

    public static function isConnected(int $userId): bool
    {
        return Database::selectOne(
            'SELECT id FROM oauth_connections
             WHERE user_id = :uid AND provider = :provider AND refresh_token IS NOT NULL
             LIMIT 1',
            ['uid' => $userId, 'provider' => 'google']
        ) !== null;
    }

    /** Mapped connections (property + website) with decrypted tokens. */
    public static function mappedForUser(int $userId): array
    {
        $rows = Database::select(
            'SELECT * FROM oauth_connections
             WHERE user_id = :uid AND provider = :provider
               AND property_url IS NOT NULL AND website_id IS NOT NULL
             ORDER BY id ASC',
            ['uid' => $userId, 'provider' => 'google']
        );
        foreach ($rows as &$row) {
            $row['access_token'] = TokenCipher::decrypt($row['access_token'] ?? null);
            $row['refresh_token'] = TokenCipher::decrypt($row['refresh_token'] ?? null);
        }
        return $rows;
    }

    /** Every mapped connection across users (for the CLI sync script). */
    public static function allMapped(): array
    {
        $rows = Database::select(
            'SELECT * FROM oauth_connections
             WHERE provider = :provider
               AND property_url IS NOT NULL AND website_id IS NOT NULL
             ORDER BY user_id ASC, id ASC',
            ['provider' => 'google']
        );
        foreach ($rows as &$row) {
            $row['access_token'] = TokenCipher::decrypt($row['access_token'] ?? null);
            $row['refresh_token'] = TokenCipher::decrypt($row['refresh_token'] ?? null);
        }
        return $rows;
    }

    /** Any one row for the user with decrypted tokens (for API calls). */
    public static function firstWithTokens(int $userId): ?array
    {
        $row = Database::selectOne(
            'SELECT * FROM oauth_connections
             WHERE user_id = :uid AND provider = :provider
             ORDER BY id ASC LIMIT 1',
            ['uid' => $userId, 'provider' => 'google']
        );
        if ($row === null) {
            return null;
        }
        $row['access_token'] = TokenCipher::decrypt($row['access_token'] ?? null);
        $row['refresh_token'] = TokenCipher::decrypt($row['refresh_token'] ?? null);
        return $row;
    }

    /**
     * Save fresh tokens from the OAuth callback. Existing property
     * mappings are kept; their tokens are refreshed in place.
     */
    public static function saveTokens(
        int $userId,
        string $accessToken,
        ?string $refreshToken,
        ?string $expiresAt,
        string $scopes
    ): void {
        $existing = Database::select(
            'SELECT id, refresh_token FROM oauth_connections
             WHERE user_id = :uid AND provider = :provider ORDER BY id ASC',
            ['uid' => $userId, 'provider' => 'google']
        );
        $encryptedAccess = TokenCipher::encrypt($accessToken);
        if ($existing === []) {
            Database::execute(
                'INSERT INTO oauth_connections
                    (user_id, provider, property_url, website_id, access_token,
                     refresh_token, token_expires_at, scopes)
                 VALUES (:uid, :provider, NULL, NULL, :access, :refresh, :expires, :scopes)',
                [
                    'uid' => $userId,
                    'provider' => 'google',
                    'access' => $encryptedAccess,
                    'refresh' => $refreshToken !== null ? TokenCipher::encrypt($refreshToken) : null,
                    'expires' => $expiresAt,
                    'scopes' => $scopes,
                ]
            );
            return;
        }
        foreach ($existing as $row) {
            // Google only returns a refresh token on first consent; keep
            // the stored one when the new response has none.
            $keepRefresh = $refreshToken === null && !empty($row['refresh_token']);
            Database::execute(
                'UPDATE oauth_connections
                 SET access_token = :access,
                     refresh_token = :refresh,
                     token_expires_at = :expires,
                     scopes = :scopes
                 WHERE id = :id',
                [
                    'access' => $encryptedAccess,
                    'refresh' => $keepRefresh
                        ? $row['refresh_token']
                        : ($refreshToken !== null ? TokenCipher::encrypt($refreshToken) : null),
                    'expires' => $expiresAt,
                    'scopes' => $scopes,
                    'id' => (int) $row['id'],
                ]
            );
        }
    }

    /** Update the access token after a refresh (all rows for the user). */
    public static function updateAccessToken(int $userId, string $accessToken, ?string $expiresAt): void
    {
        Database::execute(
            'UPDATE oauth_connections
             SET access_token = :access, token_expires_at = :expires
             WHERE user_id = :uid AND provider = :provider',
            [
                'access' => TokenCipher::encrypt($accessToken),
                'expires' => $expiresAt,
                'uid' => $userId,
                'provider' => 'google',
            ]
        );
    }

    /**
     * Map a verified property to one of the user's websites.
     * Returns false when the user has no connection row to map from.
     */
    public static function mapProperty(int $userId, string $propertyUrl, int $websiteId): bool
    {
        $base = self::firstWithTokens($userId);
        if ($base === null) {
            return false;
        }
        // Re-mapping the same property just moves it to the new website.
        $sameProperty = Database::selectOne(
            'SELECT id FROM oauth_connections
             WHERE user_id = :uid AND provider = :provider AND property_url = :property
             LIMIT 1',
            ['uid' => $userId, 'provider' => 'google', 'property' => $propertyUrl]
        );
        if ($sameProperty !== null) {
            Database::execute(
                'UPDATE oauth_connections SET website_id = :wid WHERE id = :id',
                ['wid' => $websiteId, 'id' => (int) $sameProperty['id']]
            );
            return true;
        }
        // Use the unmapped callback row first, otherwise copy tokens.
        $unmapped = Database::selectOne(
            'SELECT id FROM oauth_connections
             WHERE user_id = :uid AND provider = :provider AND property_url IS NULL
             ORDER BY id ASC LIMIT 1',
            ['uid' => $userId, 'provider' => 'google']
        );
        if ($unmapped !== null) {
            Database::execute(
                'UPDATE oauth_connections
                 SET property_url = :property, website_id = :wid WHERE id = :id',
                [
                    'property' => $propertyUrl,
                    'wid' => $websiteId,
                    'id' => (int) $unmapped['id'],
                ]
            );
            return true;
        }
        Database::execute(
            'INSERT INTO oauth_connections
                (user_id, provider, property_url, website_id, access_token,
                 refresh_token, token_expires_at, scopes)
             VALUES (:uid, :provider, :property, :wid, :access, :refresh, :expires, :scopes)',
            [
                'uid' => $userId,
                'provider' => 'google',
                'property' => $propertyUrl,
                'wid' => $websiteId,
                'access' => TokenCipher::encrypt((string) ($base['access_token'] ?? '')),
                'refresh' => !empty($base['refresh_token'])
                    ? TokenCipher::encrypt((string) $base['refresh_token'])
                    : null,
                'expires' => $base['token_expires_at'] ?? null,
                'scopes' => $base['scopes'] ?? null,
            ]
        );
        return true;
    }

    /** Remove one property mapping (tokens stay for other mappings). */
    public static function unmapOwn(int $id, int $userId): bool
    {
        $row = Database::selectOne(
            'SELECT id, property_url FROM oauth_connections
             WHERE id = :id AND user_id = :uid AND provider = :provider LIMIT 1',
            ['id' => $id, 'uid' => $userId, 'provider' => 'google']
        );
        if ($row === null || $row['property_url'] === null) {
            return false;
        }
        $mappedCount = Database::selectOne(
            'SELECT COUNT(*) AS c FROM oauth_connections
             WHERE user_id = :uid AND provider = :provider AND property_url IS NOT NULL',
            ['uid' => $userId, 'provider' => 'google']
        );
        if ((int) ($mappedCount['c'] ?? 0) <= 1) {
            // Keep the connection itself; only clear the mapping.
            return Database::execute(
                'UPDATE oauth_connections SET property_url = NULL, website_id = NULL
                 WHERE id = :id AND user_id = :uid',
                ['id' => $id, 'uid' => $userId]
            ) >= 0;
        }
        return Database::execute(
            'DELETE FROM oauth_connections WHERE id = :id AND user_id = :uid',
            ['id' => $id, 'uid' => $userId]
        ) > 0;
    }

    /** Disconnect completely: delete every row for the user. */
    public static function disconnect(int $userId): void
    {
        Database::execute(
            'DELETE FROM oauth_connections WHERE user_id = :uid AND provider = :provider',
            ['uid' => $userId, 'provider' => 'google']
        );
    }
}
