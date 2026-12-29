<?php
declare(strict_types=1);

namespace App\Models;

final class Category
{
    /** Categories with approved-website counts, most populated first. */
    public static function allWithCounts(): array
    {
        return Database::select(
            "SELECT c.*, COUNT(w.id) AS website_count
             FROM categories c
             LEFT JOIN websites w
               ON w.category_id = c.id AND w.status = 'approved'
             WHERE c.is_active = 1
             GROUP BY c.id
             ORDER BY website_count DESC, c.sort_order ASC, c.name ASC"
        );
    }

    public static function popular(int $limit = 8): array
    {
        return array_slice(self::allWithCounts(), 0, $limit);
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::selectOne(
            'SELECT * FROM categories WHERE slug = :slug AND is_active = 1 LIMIT 1',
            ['slug' => $slug]
        );
    }

    public static function findById(int $id): ?array
    {
        return Database::selectOne(
            'SELECT * FROM categories WHERE id = :id AND is_active = 1 LIMIT 1',
            ['id' => $id]
        );
    }

    /** Active categories in display order (for the submission form). */
    public static function allActive(): array
    {
        return Database::select(
            'SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC'
        );
    }

    /* ---------------- Admin management (Phase 5) ---------------- */

    /** All categories (including inactive) with website counts. */
    public static function allForAdmin(): array
    {
        return Database::select(
            "SELECT c.*, COUNT(w.id) AS website_count
             FROM categories c
             LEFT JOIN websites w ON w.category_id = c.id
             GROUP BY c.id
             ORDER BY c.sort_order ASC, c.name ASC"
        );
    }

    public static function findAnyById(int $id): ?array
    {
        return Database::selectOne(
            'SELECT * FROM categories WHERE id = :id LIMIT 1', ['id' => $id]
        );
    }

    public static function slugTaken(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM categories WHERE slug = :slug';
        $params = ['slug' => $slug];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude';
            $params['exclude'] = $excludeId;
        }
        return Database::selectOne($sql . ' LIMIT 1', $params) !== null;
    }

    public static function create(array $data): ?int
    {
        $result = Database::execute(
            'INSERT INTO categories (name, slug, description, icon, sort_order, is_active)
             VALUES (:name, :slug, :description, :icon, :sort_order, :is_active)',
            $data
        );
        return $result < 0 ? null : (int) Database::lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        return Database::execute(
            'UPDATE categories SET name = :name, slug = :slug,
                    description = :description, icon = :icon,
                    sort_order = :sort_order, is_active = :is_active
             WHERE id = :id',
            $data
        ) >= 0;
    }

    /** Delete a category; websites keep existing with category NULL (FK). */
    public static function delete(int $id): bool
    {
        return Database::execute(
            'DELETE FROM categories WHERE id = :id', ['id' => $id]
        ) > 0;
    }

}
