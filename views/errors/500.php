<?php

declare(strict_types=1);
?>
<section class="error-section">
    <div class="container">
        <div class="surface-card error-card">
            <span class="badge badge--secondary">System Error</span>
            <div class="error-card__code">500</div>
            <h1 class="error-card__title">Something Went Wrong</h1>
            <p class="error-card__message">
                An unexpected error occurred while processing your request. Please try again shortly.
            </p>
            <?php if (!empty($debugMessage)): ?>
                <p class="error-card__message"><code><?= e($debugMessage) ?></code></p>
            <?php endif; ?>
            <a href="<?= e(url('/')) ?>" class="btn btn--primary">Back to Home</a>
        </div>
    </div>
</section>
