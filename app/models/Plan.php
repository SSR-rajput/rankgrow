<?php
declare(strict_types=1);

namespace App\Models;

final class Plan
{
    public static function active(): array
    {
        $plans = Database::select(
            'SELECT * FROM plans WHERE is_active = 1 ORDER BY sort_order ASC, price ASC'
        );
        foreach ($plans as &$plan) {
            $features = json_decode($plan['features'] ?? '[]', true);
            $plan['features_list'] = is_array($features) ? $features : [];
        }
        return $plans;
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::selectOne(
            'SELECT * FROM plans WHERE slug = :slug AND is_active = 1 LIMIT 1',
            ['slug' => $slug]
        );
    }

    /**
     * The plan that currently applies to a user: their active subscription
     * plan when one exists (Phase 4 payments), otherwise the Free plan.
     * The Featured Promotion one-time plan never raises the listing limit.
     */
    public static function forUser(int $userId): ?array
    {
        $plan = Database::selectOne(
            "SELECT p.* FROM subscriptions s
             JOIN plans p ON p.id = s.plan_id
             WHERE s.user_id = :uid AND s.status = 'active'
               AND (s.ends_at IS NULL OR s.ends_at > NOW())
               AND p.billing_period <> 'one_time'
             ORDER BY s.created_at DESC
             LIMIT 1",
            ['uid' => $userId]
        );
        return $plan ?: self::findBySlug('free');
    }

    /** Maximum website listings allowed for this user under their plan. */
    public static function maxWebsitesForUser(int $userId): int
    {
        $plan = self::forUser($userId);
        return $plan ? max(0, (int) $plan['max_websites']) : 1;
    }

    /**
     * Maximum tracked keywords for this user (Phase 4), from the plan's
     * max_keywords column. Seeded limits: Free 3, Pro 25, Business 100.
     */
    public static function maxKeywordsForUser(int $userId): int
    {
        $plan = self::forUser($userId);
        return $plan ? max(0, (int) $plan['max_keywords']) : 3;
    }

    /**
     * SEO audit allowance for the user's current plan (Phase 3).
     *
     * Defaults by plan slug (documented in the README):
     *  - Free:     5 audits/day,  broken-link sample of 5  (basic audit)
     *  - Pro:      30 audits/day, broken-link sample of 15 (detailed audit)
     *  - Business: 100 audits/day, broken-link sample of 25 (advanced audit)
     * Unknown/custom plans fall back to the Free allowance.
     *
     * @return array{per_day: int, link_sample: int, level: string}
     */
    public static function auditAllowanceForUser(int $userId): array
    {
        $plan = self::forUser($userId);
        return match ($plan['slug'] ?? 'free') {
            'pro' => ['per_day' => 30, 'link_sample' => 15, 'level' => 'Detailed'],
            'business' => ['per_day' => 100, 'link_sample' => 25, 'level' => 'Advanced'],
            default => ['per_day' => 5, 'link_sample' => 5, 'level' => 'Basic'],
        };
    }

    /* ---------------- Admin management (Phase 5) ---------------- */

    /** All plans including inactive, for the admin panel. */
    public static function allForAdmin(): array
    {
        $plans = Database::select(
            'SELECT * FROM plans ORDER BY sort_order ASC, price ASC'
        );
        foreach ($plans as &$plan) {
            $features = json_decode($plan['features'] ?? '[]', true);
            $plan['features_list'] = is_array($features) ? $features : [];
        }
        return $plans;
    }

    public static function findAnyById(int $id): ?array
    {
        $plan = Database::selectOne(
            'SELECT * FROM plans WHERE id = :id LIMIT 1', ['id' => $id]
        );
        if ($plan !== null) {
            $features = json_decode($plan['features'] ?? '[]', true);
            $plan['features_list'] = is_array($features) ? $features : [];
        }
        return $plan;
    }

    /** Update editable plan fields (price, limits, features, flags). */
    public static function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        return Database::execute(
            'UPDATE plans SET name = :name, description = :description,
                    price = :price, billing_period = :billing_period,
                    duration_days = :duration_days,
                    max_websites = :max_websites, max_keywords = :max_keywords,
                    featured_credits = :featured_credits, features = :features,
                    is_popular = :is_popular, is_active = :is_active,
                    sort_order = :sort_order
             WHERE id = :id',
            $data
        ) >= 0;
    }

}
