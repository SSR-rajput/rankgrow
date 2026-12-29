<section class="rg-section pt-2">
    <div class="container">
        <h1 class="rg-section-title">SEO Tools</h1>
        <p class="rg-muted" style="max-width:760px">
            RankGrow SEO tools give you clear, practical diagnostics for your website.
            Scores shown are internal diagnostic scores to help you prioritise fixes —
            they are not Google ranking scores and do not guarantee rankings.
        </p>

        <div class="row g-3 mt-3">
            <?php
            $tools = [
                ['bi-clipboard2-pulse', 'SEO Audit', 'Available now',
                 'Meta title and description, H1/H2 headings, image alt text, canonical URL, robots.txt, sitemap, broken links, HTTPS and mobile checks — with passed checks, failed checks and improvement suggestions. Run audits on your submitted websites from your dashboard.'],
                ['bi-lightning-charge', 'PageSpeed Insights', 'Available now',
                 'Performance, accessibility, best practices, SEO and Core Web Vitals from the official Google PageSpeed Insights API, included in your audit report when the server API key is configured.'],
                ['bi-graph-up', 'Keyword Tracking', 'Available now',
                 'Connect your verified Google Search Console property to see clicks, impressions, CTR and average position for your search queries. Average position is reported exactly as Search Console defines it — it is not a live search-result rank.'],
            ];
            foreach ($tools as [$icon, $name, $badge, $text]):
            ?>
                <div class="col-md-4">
                    <article class="rg-card rg-tool-card h-100">
                        <i class="bi <?= e($icon) ?>"></i>
                        <h2 class="h5"><?= e($name) ?></h2>
                        <span class="badge rg-badge-category align-self-start mb-2"><?= e($badge) ?></span>
                        <p class="rg-muted small"><?= e($text) ?></p>
                        <?php if (current_user()): ?>
                            <a class="btn btn-rg-outline btn-sm mt-auto"
                               href="<?= $name === 'Keyword Tracking' ? '/user/keywords' : '/user/audits' ?>">
                                <?= $name === 'Keyword Tracking' ? 'Track Keywords' : 'Run an SEO Audit' ?>
                            </a>
                        <?php else: ?>
                            <a class="btn btn-rg-outline btn-sm mt-auto" href="/register">Create Free Account</a>
                        <?php endif; ?>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="rg-card mt-4">
            <h2 class="h5">Our approach to SEO</h2>
            <p class="rg-muted mb-0">
                We do not create artificial backlinks and we do not promise ranking
                improvements. RankGrow helps you publish a quality listing, find
                technical issues and measure real search performance from your own
                Search Console data — so you can grow organically.
            </p>
        </div>
    </div>
</section>
