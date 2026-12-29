<section class="rg-section">
    <div class="container text-center">
        <span class="rg-logo" style="width:64px;height:64px;font-size:1.7rem">
            <i class="bi bi-compass"></i>
        </span>
        <h1 class="rg-section-title mt-4">404 — Page Not Found</h1>
        <p class="rg-muted mx-auto" style="max-width:520px">
            <?= e($message ?: 'The page you are looking for could not be found.') ?>
        </p>
        <div class="d-flex justify-content-center gap-2 flex-wrap mt-3">
            <a class="btn btn-rg-primary" href="/">Back to Home</a>
            <a class="btn btn-rg-outline" href="/explore">Explore Websites</a>
        </div>
    </div>
</section>
