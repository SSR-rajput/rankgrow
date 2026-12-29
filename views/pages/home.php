<?php /** Home page — all sections render real database rows or honest empty states. */ ?>

<section class="rg-hero">
    <div class="container">
        <span class="rg-hero-badge"><i class="bi bi-stars me-1"></i>Website Directory + SEO Growth Platform</span>
        <h1>Get Discovered.<br><span class="rg-gradient-text">Grow Organically.</span></h1>
        <p class="lead">
            Submit your website to the RankGrow directory, get listed in the right
            category, audit your SEO performance and track your growth — all in one place.
        </p>

        <form class="rg-search" method="get" action="/explore" role="search">
            <input type="search" name="q" placeholder="Search websites by name or keyword…"
                   aria-label="Search websites">
            <button class="btn btn-rg-primary" type="submit">
                <i class="bi bi-search me-1"></i>Search
            </button>
        </form>

        <div class="mt-4 d-flex justify-content-center gap-2 flex-wrap">
            <a class="btn btn-rg-primary btn-lg" href="/submit-website">
                <i class="bi bi-plus-circle me-2"></i>Submit Your Website
            </a>
            <a class="btn btn-rg-outline btn-lg" href="/seo-tools">
                <i class="bi bi-speedometer2 me-2"></i>Free SEO Tools
            </a>
        </div>

        <div class="row justify-content-center mt-5 g-3">
            <div class="col-4 col-md-2 rg-stat">
                <strong><?= number_format($stats['websites']) ?></strong><span>Websites Listed</span>
            </div>
            <div class="col-4 col-md-2 rg-stat">
                <strong><?= number_format($stats['categories']) ?></strong><span>Categories</span>
            </div>
            <div class="col-4 col-md-2 rg-stat">
                <strong><?= number_format($stats['users']) ?></strong><span>Registered Users</span>
            </div>
        </div>

        <?php if (!$dbAvailable): ?>
            <div class="alert alert-warning mt-4 text-start mx-auto" style="max-width:720px">
                <strong>Setup required:</strong> the database is not connected yet.
                Import <code>database/schema.sql</code> and <code>database/seed.sql</code>,
                then configure your <code>.env</code> file. See the README for step-by-step instructions.
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="rg-section">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="rg-section-title mb-1">Popular Categories</h2>
                <p class="rg-muted mb-0">Discover quality websites in your niche.</p>
            </div>
            <a href="/categories" class="text-decoration-none">View all <i class="bi bi-arrow-right"></i></a>
        </div>
        <?php if ($categories): ?>
            <div class="row g-3">
                <?php foreach ($categories as $category): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <a class="rg-card rg-category-card text-decoration-none h-100"
                           href="/explore?category=<?= e($category['slug']) ?>">
                            <i class="bi <?= e($category['icon'] ?: 'bi-grid') ?>"></i>
                            <strong class="text-white"><?= e($category['name']) ?></strong>
                            <span class="rg-muted small">
                                <?= number_format((int) $category['website_count']) ?> websites
                            </span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="rg-empty">
                <i class="bi bi-grid"></i>
                Categories will appear here once the database seed has been imported.
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
$sections = [
    ['Featured Websites', 'Promoted listings from our partners. Paid placements are labelled as sponsored.', $featured, 'bi-megaphone'],
    ['Recently Added', 'The newest approved websites in the directory.', $recent, 'bi-clock-history'],
    ['Popular Websites', 'The most viewed listings on RankGrow.', $popular, 'bi-fire'],
];
foreach ($sections as [$heading, $sub, $websites, $icon]):
?>
<section class="rg-section pt-0">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="rg-section-title mb-1"><?= e($heading) ?></h2>
                <p class="rg-muted mb-0"><?= e($sub) ?></p>
            </div>
            <a href="/explore" class="text-decoration-none">Explore all <i class="bi bi-arrow-right"></i></a>
        </div>
        <?php if ($websites): ?>
            <div class="row g-3">
                <?php foreach ($websites as $website): ?>
                    <?php require BASE_PATH . '/views/components/website-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="rg-empty">
                <i class="bi <?= e($icon) ?>"></i>
                No websites here yet. Be the first to
                <a href="/submit-website">submit your website</a> and get discovered.
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endforeach; ?>

<section class="rg-section pt-0">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="rg-section-title">SEO Tools That Help You Grow</h2>
            <p class="rg-muted mx-auto" style="max-width:680px">
                Practical diagnostics for real websites — no ranking guarantees,
                just clear checks and improvement suggestions.
            </p>
        </div>
        <div class="row g-3">
            <?php
            $tools = [
                ['bi-clipboard2-pulse', 'SEO Audit', 'Meta tags, headings, image alt text, canonical, robots.txt, sitemap and HTTPS checks with a clear internal diagnostic score.'],
                ['bi-lightning-charge', 'PageSpeed Insights', 'Performance, accessibility, best practices and Core Web Vitals powered by the Google PageSpeed Insights API.'],
                ['bi-graph-up', 'Keyword Tracking', 'Track search performance for your verified website through Google Search Console — clicks, impressions, CTR and average position.'],
            ];
            foreach ($tools as [$icon, $name, $text]):
            ?>
                <div class="col-md-4">
                    <article class="rg-card rg-tool-card h-100">
                        <i class="bi <?= e($icon) ?>"></i>
                        <h3 class="h5"><?= e($name) ?></h3>
                        <p class="rg-muted mb-3"><?= e($text) ?></p>
                        <a class="mt-auto text-decoration-none" href="/seo-tools">
                            Learn more <i class="bi bi-arrow-right"></i>
                        </a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="rg-section pt-0">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="rg-section-title">Simple, Honest Pricing</h2>
            <p class="rg-muted">Start free. Upgrade only when you need more listings and deeper reports.</p>
        </div>
        <?php if ($plans): ?>
            <div class="row g-3 pt-3">
                <?php foreach ($plans as $plan): ?>
                    <?php require BASE_PATH . '/views/components/pricing-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="rg-empty">
                <i class="bi bi-tag"></i>
                Pricing plans will appear here once the database seed has been imported.
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="rg-section pt-0">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="rg-section-title mb-1">Latest from the Blog</h2>
                <p class="rg-muted mb-0">SEO guides and growth strategies from the RankGrow team.</p>
            </div>
            <a href="/blog" class="text-decoration-none">All articles <i class="bi bi-arrow-right"></i></a>
        </div>
        <?php if ($posts): ?>
            <div class="row g-3">
                <?php foreach ($posts as $post): ?>
                    <div class="col-md-4">
                        <article class="rg-card h-100">
                            <?php if (!empty($post['category_name'])): ?>
                                <span class="badge rg-badge-category align-self-start mb-2">
                                    <?= e($post['category_name']) ?>
                                </span>
                            <?php endif; ?>
                            <h3 class="h6"><a class="rg-card-title" href="/blog/<?= e($post['slug']) ?>"><?= e($post['title']) ?></a></h3>
                            <p class="rg-muted small rg-clamp-2"><?= e($post['excerpt'] ?? '') ?></p>
                            <span class="rg-muted small mt-auto">
                                <?= e(date('d M Y', strtotime($post['published_at']))) ?>
                                <?php if (!empty($post['author_name'])): ?>
                                    · <?= e($post['author_name']) ?>
                                <?php endif; ?>
                            </span>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="rg-empty">
                <i class="bi bi-journal-text"></i>
                Our first articles are on the way. Check back soon for practical SEO guides.
            </div>
        <?php endif; ?>
    </div>
</section>
