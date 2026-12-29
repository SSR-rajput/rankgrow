<?php
declare(strict_types=1);

namespace App\Models;

final class BlogPost
{
    public static function latestPublished(int $limit = 3): array
    {
        return Database::select(
            "SELECT p.*, bc.name AS category_name, u.name AS author_name
             FROM blog_posts p
             LEFT JOIN blog_categories bc ON bc.id = p.blog_category_id
             LEFT JOIN users u ON u.id = p.author_id
             WHERE p.status = 'published' AND p.published_at <= :now
             ORDER BY p.published_at DESC
             LIMIT " . (int) $limit,
            ['now' => date('Y-m-d H:i:s')]
        );
    }

    /* ---------------- Public detail + admin CRUD (Phase 5) ---------------- */

    public static function findPublishedBySlug(string $slug): ?array
    {
        return Database::selectOne(
            "SELECT p.*, bc.name AS category_name, bc.slug AS category_slug,
                    u.name AS author_name
             FROM blog_posts p
             LEFT JOIN blog_categories bc ON bc.id = p.blog_category_id
             LEFT JOIN users u ON u.id = p.author_id
             WHERE p.slug = :slug AND p.status = 'published'
               AND p.published_at <= :now
             LIMIT 1",
            ['slug' => $slug, 'now' => date('Y-m-d H:i:s')]
        );
    }

    /** Slugs of published posts (for sitemap.xml). */
    public static function publishedSlugs(): array
    {
        return Database::select(
            "SELECT slug, updated_at FROM blog_posts
             WHERE status = 'published' AND published_at <= :now
             ORDER BY published_at DESC",
            ['now' => date('Y-m-d H:i:s')]
        );
    }

    public static function incrementViews(int $id): void
    {
        Database::execute(
            'UPDATE blog_posts SET views_count = views_count + 1 WHERE id = :id',
            ['id' => $id]
        );
    }

    public static function adminList(?string $status, int $limit, int $offset): array
    {
        $sql = "SELECT p.*, bc.name AS category_name, u.name AS author_name
                FROM blog_posts p
                LEFT JOIN blog_categories bc ON bc.id = p.blog_category_id
                LEFT JOIN users u ON u.id = p.author_id
                WHERE 1 = 1";
        $params = [];
        if ($status !== null && in_array($status, ['draft', 'published'], true)) {
            $sql .= ' AND p.status = :status';
            $params['status'] = $status;
        }
        $sql .= ' ORDER BY p.updated_at DESC, p.id DESC LIMIT ' . (int) $limit
            . ' OFFSET ' . (int) $offset;
        return Database::select($sql, $params);
    }

    public static function adminCount(?string $status): int
    {
        $sql = 'SELECT COUNT(*) AS c FROM blog_posts WHERE 1 = 1';
        $params = [];
        if ($status !== null && in_array($status, ['draft', 'published'], true)) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }
        $row = Database::selectOne($sql, $params);
        return (int) ($row['c'] ?? 0);
    }

    public static function findById(int $id): ?array
    {
        return Database::selectOne(
            'SELECT * FROM blog_posts WHERE id = :id LIMIT 1', ['id' => $id]
        );
    }

    public static function slugTaken(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM blog_posts WHERE slug = :slug';
        $params = ['slug' => $slug];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude';
            $params['exclude'] = $excludeId;
        }
        return Database::selectOne($sql . ' LIMIT 1', $params) !== null;
    }

    public static function uniqueSlug(string $title, ?int $excludeId = null): string
    {
        $base = mb_substr(slugify($title), 0, 240);
        $slug = $base;
        $suffix = 2;
        while (self::slugTaken($slug, $excludeId)) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }
        return $slug;
    }

    public static function create(array $data): ?int
    {
        $result = Database::execute(
            'INSERT INTO blog_posts
                (author_id, blog_category_id, title, slug, excerpt, body,
                 featured_image, seo_title, meta_description, status, published_at)
             VALUES
                (:author_id, :blog_category_id, :title, :slug, :excerpt, :body,
                 :featured_image, :seo_title, :meta_description, :status, :published_at)',
            $data
        );
        return $result < 0 ? null : (int) Database::lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        return Database::execute(
            'UPDATE blog_posts SET
                blog_category_id = :blog_category_id, title = :title, slug = :slug,
                excerpt = :excerpt, body = :body, featured_image = :featured_image,
                seo_title = :seo_title, meta_description = :meta_description,
                status = :status, published_at = :published_at
             WHERE id = :id',
            $data
        ) >= 0;
    }

    public static function delete(int $id): bool
    {
        return Database::execute(
            'DELETE FROM blog_posts WHERE id = :id', ['id' => $id]
        ) > 0;
    }

    /* ---------------- Blog categories ---------------- */

    public static function categories(): array
    {
        return Database::select(
            'SELECT bc.*, COUNT(p.id) AS post_count
             FROM blog_categories bc
             LEFT JOIN blog_posts p ON p.blog_category_id = bc.id
             GROUP BY bc.id ORDER BY bc.name ASC'
        );
    }

    public static function createCategory(string $name, string $description): ?int
    {
        $slug = slugify($name);
        $base = $slug;
        $suffix = 2;
        while (Database::selectOne(
            'SELECT id FROM blog_categories WHERE slug = :slug LIMIT 1',
            ['slug' => $slug]
        ) !== null) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }
        $result = Database::execute(
            'INSERT INTO blog_categories (name, slug, description)
             VALUES (:name, :slug, :description)',
            ['name' => $name, 'slug' => $slug, 'description' => $description ?: null]
        );
        return $result < 0 ? null : (int) Database::lastInsertId();
    }

    public static function deleteCategory(int $id): bool
    {
        return Database::execute(
            'DELETE FROM blog_categories WHERE id = :id', ['id' => $id]
        ) > 0;
    }

}
