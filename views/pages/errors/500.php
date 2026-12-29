<section class="rg-section">
    <div class="container text-center">
        <span class="rg-logo" style="width:64px;height:64px;font-size:1.7rem">
            <i class="bi bi-exclamation-triangle"></i>
        </span>
        <h1 class="rg-section-title mt-4">Something Went Wrong</h1>
        <p class="rg-muted mx-auto" style="max-width:520px">
            <?= e($message ?: 'An unexpected error occurred. Please try again in a moment.') ?>
        </p>
        <a class="btn btn-rg-primary mt-3" href="/">Back to Home</a>
    </div>
</section>
