<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="completion-page">
    <div class="completion-card">
        <div class="completion-icon">🎉</div>
        <h1>Module Complete!</h1>
        <p><?= Sanitizer::html($module['title'] ?? 'Module') ?></p>
        <a href="<?= APP_URL ?>/modules" class="btn btn-primary">Back to Modules</a>
    </div>
</div>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
