<section class="rg-section pt-2">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h1 class="rg-section-title">About RankGrow</h1>
                <p class="lead rg-muted">
                    Get Discovered. Grow Organically.
                </p>
                <p class="rg-muted">
                    RankGrow is a website directory and SEO growth platform built for
                    businesses, creators and agencies who want to be found online —
                    without shortcuts. Website owners submit their sites, our team
                    reviews every submission, and approved websites are listed in
                    relevant categories where real visitors can discover them.
                </p>
                <p class="rg-muted">
                    Beyond the directory, RankGrow provides practical SEO tools:
                    a technical SEO audit, Google PageSpeed Insights reports and
                    keyword performance tracking through your own verified Google
                    Search Console data.
                </p>

                <div class="row g-3 my-4">
                    <?php
                    $values = [
                        ['bi-patch-check', 'Quality first', 'Every listing is reviewed before publication. Spam and low-quality submissions are rejected.'],
                        ['bi-eye', 'Honest labelling', 'Paid placements are clearly marked as sponsored. We never disguise advertising as organic results.'],
                        ['bi-graph-up-arrow', 'Real data', 'Search performance comes from your own Search Console property — no scraped or invented ranking numbers.'],
                    ];
                    foreach ($values as [$icon, $name, $text]):
                    ?>
                        <div class="col-md-4">
                            <article class="rg-card rg-tool-card h-100">
                                <i class="bi <?= e($icon) ?>"></i>
                                <h2 class="h6"><?= e($name) ?></h2>
                                <p class="rg-muted small mb-0"><?= e($text) ?></p>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>

                <p class="rg-muted">
                    We do not create artificial backlinks and we do not guarantee
                    Google rankings. Our goal is simple: help good websites get
                    discovered and give owners the tools to keep improving.
                </p>
                <div class="d-flex gap-2 flex-wrap mt-4">
                    <a class="btn btn-rg-primary" href="/submit-website">Submit Your Website</a>
                    <a class="btn btn-rg-outline" href="/contact">Contact Us</a>
                </div>
            </div>
        </div>
    </div>
</section>
