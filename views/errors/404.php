<?php

declare(strict_types=1);
?>
<section class="error-section">
    <div class="container">
        <div class="surface-card error-card">
            <span class="badge badge--secondary">Route Not Found</span>
            <div class="error-card__code">404</div>
            <h1 class="error-card__title">Page Not Found</h1>
            <p class="error-card__message">
                The requested route <strong><?= e($requestedPath ?? '/') ?></strong> does not exist or has not been enabled yet.
            </p>
            <a href="<?= e(url('/')) ?>" class="btn btn--primary">Back to Home</a>
        </div>
    </div>
</section>
