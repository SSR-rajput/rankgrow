<?php
declare(strict_types=1);

namespace App\Models;

final class Website
{
    private const COLUMNS = 'w.*, c.name AS category_name, c.slug AS category_slug,
                             u.name AS owner_name, u.email AS owner_email';

    private const JOINS = 'FROM websites w
                           LEFT JOIN categories c ON c.id = w.category_id
                           LEFT JOIN users u ON u.id = w.user_id';

    /** Statuses that occupy a plan listing slot (rejected ones do not). */
    public const ACTIVE_STATUSES = ['pending', 'approved', 'changes_requested', 'suspended'];

    public const STATUSES = ['pending', 'approved', 'rejected', 'changes_requested', 'suspended'];

    public static function featured(int $limit = 6): array
    {
        return Database::select(
            'SELECT ' . self::COLUMNS . ' ' . self::JOINS . "
             WHERE w.status = 'approved'
               AND (w.is_featured = 1 AND (w.featured_until IS NULL OR w.featured_until > NOW()))
             ORDER BY w.featured_until DESC, w.views_count DESC
             LIMIT " . (int) $limit
        );
    }

    public static function recent(int $limit = 6): array
    {
        return Database::select(
            'SELECT ' . self::COLUMNS . ' ' . self::JOINS . "
             WHERE w.status = 'approved'
             ORDER BY w.approved_at DESC, w.created_at DESC
             LIMIT " . (int) $limit
        );
    }

    public static function popular(int $limit = 6): array
    {
        return Database::select(
            'SELECT ' . self::COLUMNS . ' ' . self::JOINS . "
             WHERE w.status = 'approved'
             ORDER BY w.views_count DESC, w.created_at DESC
             LIMIT " . (int) $limit
        );
    }

    /**
     * Directory search with optional keyword, category slug filter and sort.
     * $sort is whitelisted: featured (default), newest, popular, name.
     */
    public static function search(?string $query, ?string $categorySlug, int $limit = 24, string $sort = 'featured', int $offset = 0): array
    {
        $sql = 'SELECT ' . self::COLUMNS . ' ' . self::JOINS . " WHERE w.status = 'approved'";
        $params = [];
        if ($query !== null && trim($query) !== '') {
            // Distinct placeholders: PDO with emulated prepares off cannot
            // reuse one named parameter multiple times in a statement.
            $sql .= ' AND (w.name LIKE :q1 OR w.short_description LIKE :q2 OR w.keywords LIKE :q3 OR w.domain LIKE :q4)';
            $like = '%' . trim($query) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }
        if ($categorySlug !== null && $categorySlug !== '') {
            $sql .= ' AND c.slug = :cat';
            $params['cat'] = $categorySlug;
        }
        $order = match ($sort) {
            'newest' => 'w.approved_at DESC, w.created_at DESC',
            'popular' => 'w.views_count DESC, w.created_at DESC',
            'name' => 'w.name ASC',
            default => 'w.is_featured DESC, w.views_count DESC, w.created_at DESC',
        };
        $sql .= ' ORDER BY ' . $order . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        return Database::select($sql, $params);
    }

    public static function findApprovedBySlug(string $slug): ?array
    {
        return Database::selectOne(
            'SELECT ' . self::COLUMNS . ' ' . self::JOINS . "
             WHERE w.slug = :slug AND w.status = 'approved' LIMIT 1",
            ['slug' => $slug]
        );
    }

    /** Approved listings related by category (for the details page). */
    public static function related(int $websiteId, ?int $categoryId, int $limit = 3): array
    {
        if (!$categoryId) {
            return [];
        }
        return Database::select(
            'SELECT ' . self::COLUMNS . ' ' . self::JOINS . "
             WHERE w.status = 'approved' AND w.category_id = :cat AND w.id <> :id
             ORDER BY w.views_count DESC, w.created_at DESC
             LIMIT " . (int) $limit,
            ['cat' => $categoryId, 'id' => $websiteId]
        );
    }

    /** Slugs of all approved listings (for sitemap.xml). */
    public static function approvedSlugs(): array
    {
        $rows = Database::select(
            "SELECT slug, updated_at FROM websites WHERE status = 'approved' ORDER BY updated_at DESC"
        );
        return $rows;
    }

    public static function incrementViews(int $id): void
    {
        Database::execute('UPDATE websites SET views_count = views_count + 1 WHERE id = :id', ['id' => $id]);
    }

    public static function countByUser(int $userId): int
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) AS c FROM websites WHERE user_id = :uid',
            ['uid' => $userId]
        );
        return (int) ($row['c'] ?? 0);
    }

    /** Websites that count against the plan listing limit. */
    public static function countActiveByUser(int $userId): int
    {
        $placeholders = [];
        $params = ['uid' => $userId];
        foreach (self::ACTIVE_STATUSES as $i => $status) {
            $placeholders[] = ':st' . $i;
            $params['st' . $i] = $status;
        }
        $row = Database::selectOne(
            'SELECT COUNT(*) AS c FROM websites WHERE user_id = :uid AND status IN ('
            . implode(',', $placeholders) . ')',
            $params
        );
        return (int) ($row['c'] ?? 0);
    }

    public static function countByStatus(string $status): int
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) AS c FROM websites WHERE status = :status',
            ['status' => $status]
        );
        return (int) ($row['c'] ?? 0);
    }

    /** @return array<string,int> status => count, for admin tabs. */
    public static function countsByStatus(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach (Database::select('SELECT status, COUNT(*) AS c FROM websites GROUP BY status') as $row) {
            $counts[$row['status']] = (int) $row['c'];
        }
        return $counts;
    }

    public static function findById(int $id): ?array
    {
        return Database::selectOne(
            'SELECT ' . self::COLUMNS . ' ' . self::JOINS . ' WHERE w.id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    /** A website only when it belongs to the given user (isolation guard). */
    public static function findOwnById(int $id, int $userId): ?array
    {
        return Database::selectOne(
            'SELECT ' . self::COLUMNS . ' ' . self::JOINS . '
             WHERE w.id = :id AND w.user_id = :uid LIMIT 1',
            ['id' => $id, 'uid' => $userId]
        );
    }

    public static function forUser(int $userId): array
    {
        return Database::select(
            'SELECT ' . self::COLUMNS . ' ' . self::JOINS . '
             WHERE w.user_id = :uid ORDER BY w.updated_at DESC, w.created_at DESC',
            ['uid' => $userId]
        );
    }

    /** Admin queue: optional status filter + keyword search, oldest first for pending. */
    public static function adminList(?string $status, ?string $query, int $limit = 100): array
    {
        $sql = 'SELECT ' . self::COLUMNS . ' ' . self::JOINS . ' WHERE 1 = 1';
        $params = [];
        if ($status !== null && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND w.status = :status';
            $params['status'] = $status;
        }
        if ($query !== null && trim($query) !== '') {
            $sql .= ' AND (w.name LIKE :q1 OR w.domain LIKE :q2 OR u.email LIKE :q3)';
            $like = '%' . trim($query) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        // Pending review queue is first-in-first-out; other lists newest first.
        $sql .= ($status === 'pending')
            ? ' ORDER BY w.submitted_at ASC, w.id ASC'
            : ' ORDER BY w.updated_at DESC, w.id DESC';
        $sql .= ' LIMIT ' . (int) $limit;
        return Database::select($sql, $params);
    }

    /**
     * Duplicate detection: same normalised domain already listed or awaiting
     * review (rejected submissions do not block a fresh submission).
     */
    public static function domainTaken(string $domain, ?int $excludeId = null): bool
    {
        $sql = "SELECT id FROM websites
                WHERE domain = :domain AND status IN ('pending','approved','changes_requested','suspended')";
        $params = ['domain' => $domain];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude';
            $params['exclude'] = $excludeId;
        }
        return Database::selectOne($sql . ' LIMIT 1', $params) !== null;
    }

    public static function slugTaken(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM websites WHERE slug = :slug';
        $params = ['slug' => $slug];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude';
            $params['exclude'] = $excludeId;
        }
        return Database::selectOne($sql . ' LIMIT 1', $params) !== null;
    }

    /** Unique slug from a website name (name, name-2, name-3, ...). */
    public static function uniqueSlug(string $name, ?int $excludeId = null): string
    {
        $base = mb_substr(slugify($name), 0, 200);
        $slug = $base;
        $suffix = 2;
        while (self::slugTaken($slug, $excludeId)) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }
        return $slug;
    }

    /** Submissions by this user in the last hour (spam prevention). */
    public static function submittedLastHour(int $userId): int
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) AS c FROM websites
             WHERE user_id = :uid AND submitted_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)',
            ['uid' => $userId]
        );
        return (int) ($row['c'] ?? 0);
    }

    /**
     * Create a pending submission. $data keys: user_id, category_id, name,
     * slug, url, domain, short_description, long_description, keywords,
     * contact_email, logo_path. Returns new id or null.
     */
    public static function create(array $data): ?int
    {
        $result = Database::execute(
            'INSERT INTO websites
                (user_id, category_id, name, slug, url, domain, short_description,
                 long_description, keywords, contact_email, logo_path, status, submitted_at)
             VALUES
                (:user_id, :category_id, :name, :slug, :url, :domain, :short_description,
                 :long_description, :keywords, :contact_email, :logo_path, :status, NOW())',
            [
                'user_id' => $data['user_id'],
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'slug' => $data['slug'],
                'url' => $data['url'],
                'domain' => $data['domain'],
                'short_description' => $data['short_description'],
                'long_description' => $data['long_description'],
                'keywords' => $data['keywords'],
                'contact_email' => $data['contact_email'],
                'logo_path' => $data['logo_path'],
                'status' => 'pending',
            ]
        );
        if ($result < 0) {
            return null;
        }
        return (int) Database::lastInsertId();
    }

    /**
     * Update an owned submission and (re)set it to pending review.
     * Editing an approved / rejected / changes-requested listing always
     * sends it back to Pending Approval.
     */
    public static function updateOwn(int $id, int $userId, array $data): bool
    {
        $result = Database::execute(
            'UPDATE websites SET
                category_id = :category_id, name = :name, url = :url, domain = :domain,
                short_description = :short_description, long_description = :long_description,
                keywords = :keywords, contact_email = :contact_email, logo_path = :logo_path,
                status = :status, admin_note = NULL, approved_at = NULL, submitted_at = NOW()
             WHERE id = :id AND user_id = :uid',
            [
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'url' => $data['url'],
                'domain' => $data['domain'],
                'short_description' => $data['short_description'],
                'long_description' => $data['long_description'],
                'keywords' => $data['keywords'],
                'contact_email' => $data['contact_email'],
                'logo_path' => $data['logo_path'],
                'status' => 'pending',
                'id' => $id,
                'uid' => $userId,
            ]
        );
        return $result >= 0;
    }

    public static function deleteOwn(int $id, int $userId): bool
    {
        return Database::execute(
            'DELETE FROM websites WHERE id = :id AND user_id = :uid',
            ['id' => $id, 'uid' => $userId]
        ) > 0;
    }

    /**
     * Admin review decision. Approve clears the note and stamps approved_at;
     * reject / request-changes store the admin reason in admin_note.
     */
    public static function setReviewStatus(int $id, string $status, ?string $adminNote): bool
    {
        if ($status === 'approved') {
            $result = Database::execute(
                'UPDATE websites SET status = :status, admin_note = NULL,
                        approved_at = NOW()
                 WHERE id = :id',
                ['status' => $status, 'id' => $id]
            );
        } else {
            $result = Database::execute(
                'UPDATE websites SET status = :status, admin_note = :note,
                        approved_at = NULL
                 WHERE id = :id',
                ['status' => $status, 'note' => $adminNote, 'id' => $id]
            );
        }
        return $result >= 0;
    }

    /** Ensure an active standard listing period exists after approval. */
    public static function ensureActiveListing(int $websiteId, int $userId): void
    {
        $existing = Database::selectOne(
            "SELECT id FROM listings
             WHERE website_id = :wid AND listing_type = 'standard' AND status = 'active'
             LIMIT 1",
            ['wid' => $websiteId]
        );
        if (!$existing) {
            Database::execute(
                "INSERT INTO listings (website_id, user_id, listing_type, status, starts_at)
                 VALUES (:wid, :uid, 'standard', 'active', NOW())",
                ['wid' => $websiteId, 'uid' => $userId]
            );
        }
    }

    /** End active listing periods when a listing is rejected / changes requested. */
    public static function deactivateListings(int $websiteId): void
    {
        Database::execute(
            "UPDATE listings SET status = 'cancelled', ends_at = NOW()
             WHERE website_id = :wid AND status = 'active'",
            ['wid' => $websiteId]
        );
    }

    /* ---------------- Admin management (Phase 5) ---------------- */

    /** Currently featured approved listings, soonest expiry first. */
    public static function featuredForAdmin(): array
    {
        return Database::select(
            'SELECT ' . self::COLUMNS . ' ' . self::JOINS . "
             WHERE w.is_featured = 1
             ORDER BY (w.featured_until IS NULL) ASC, w.featured_until ASC"
        );
    }

    /** Admin feature/unfeature. $days null = featured until removed. */
    public static function setFeatured(int $id, bool $featured, ?int $days = null): bool
    {
        if (!$featured) {
            return Database::execute(
                'UPDATE websites SET is_featured = 0, featured_until = NULL WHERE id = :id',
                ['id' => $id]
            ) >= 0;
        }
        if ($days !== null && $days > 0) {
            return Database::execute(
                'UPDATE websites SET is_featured = 1,
                        featured_until = DATE_ADD(NOW(), INTERVAL :days DAY)
                 WHERE id = :id',
                ['days' => $days, 'id' => $id]
            ) >= 0;
        }
        return Database::execute(
            'UPDATE websites SET is_featured = 1, featured_until = NULL WHERE id = :id',
            ['id' => $id]
        ) >= 0;
    }

    /** Suspend a listing: removed from the directory immediately. */
    public static function suspend(int $id, ?string $note): bool
    {
        $result = Database::execute(
            "UPDATE websites SET status = 'suspended', admin_note = :note,
                    is_featured = 0, featured_until = NULL
             WHERE id = :id",
            ['note' => $note, 'id' => $id]
        );
        if ($result >= 0) {
            self::deactivateListings($id);
        }
        return $result >= 0;
    }

    /** Lift a suspension back to its previous public state. */
    public static function unsuspend(array $website): bool
    {
        $status = !empty($website['approved_at']) ? 'approved' : 'pending';
        $result = Database::execute(
            'UPDATE websites SET status = :status, admin_note = NULL WHERE id = :id',
            ['status' => $status, 'id' => (int) $website['id']]
        );
        if ($result >= 0 && $status === 'approved') {
            self::ensureActiveListing((int) $website['id'], (int) $website['user_id']);
        }
        return $result >= 0;
    }

    /** Count approved listings for Explore pagination. */
    public static function searchCount(?string $query, ?string $categorySlug): int
    {
        $sql = 'SELECT COUNT(*) AS c ' . self::JOINS . " WHERE w.status = 'approved'";
        $params = [];
        if ($query !== null && trim($query) !== '') {
            $sql .= ' AND (w.name LIKE :q1 OR w.short_description LIKE :q2 OR w.keywords LIKE :q3 OR w.domain LIKE :q4)';
            $like = '%' . trim($query) . '%';
            $params = ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        if ($categorySlug !== null && $categorySlug !== '') {
            $sql .= ' AND c.slug = :cat';
            $params['cat'] = $categorySlug;
        }
        $row = Database::selectOne($sql, $params);
        return (int) ($row['c'] ?? 0);
    }

}
