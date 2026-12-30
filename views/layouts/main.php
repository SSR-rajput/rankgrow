<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($meta_description) ?>">
    <meta name="google-site-verification" content="_RzY8xhErGlFj-bXk_w4FfK_IRst5li_ht9s2BWJTHY">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta property="og:type" content="<?= e($og_type ?? 'website') ?>">
    <meta property="og:site_name" content="RankGrow">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($meta_description) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($title) ?>">
    <meta name="twitter:description" content="<?= e($meta_description) ?>">
    <?php if (!empty($og_image)): ?>
    <meta property="og:image" content="<?= e($og_image) ?>">
    <meta name="twitter:image" content="<?= e($og_image) ?>">
    <?php endif; ?>
    <?php if (!empty($json_ld)): ?>
    <script type="application/ld+json"><?= json_encode($json_ld, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php endif; ?>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='20' fill='%230071e3'/%3E%3Ctext x='50' y='68' font-size='55' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'%3ER%3C/text%3E%3C/svg%3E">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/app.css?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/css/app.css') ?>" rel="stylesheet">
</head>
<body>
<?php require BASE_PATH . '/views/components/navbar.php'; ?>

<main>
    <div class="container pt-3">
        <?php require BASE_PATH . '/views/components/alerts.php'; ?>
        <?php if (!empty($breadcrumbs)): ?>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb rg-breadcrumb">
                    <?php foreach ($breadcrumbs as [$label, $url]): ?>
                        <?php if ($url): ?>
                            <li class="breadcrumb-item"><a href="<?= e($url) ?>"><?= e($label) ?></a></li>
                        <?php else: ?>
                            <li class="breadcrumb-item active" aria-current="page"><?= e($label) ?></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </nav>
        <?php endif; ?>
    </div>
    <?= $content ?>
</main>

<?php require BASE_PATH . '/views/components/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/js/app.js') ?>"></script>
</body>
</html>
