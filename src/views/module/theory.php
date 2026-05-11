<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="theory-container">
    <!-- Reading Progress Bar -->
    <div class="reading-progress-bar" id="readingProgressBar"><div class="reading-progress-fill" id="readingProgressFill"></div></div>
    
    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="<?= APP_URL ?>/modules">Modules</a>
        <span class="separator">›</span>
        <span><?= Sanitizer::html($module['title']) ?></span>
    </div>

    <div class="theory-layout">
        <!-- Section Navigation (Right sidebar on desktop) -->
        <aside class="theory-nav" id="theoryNav">
            <h4>Sections</h4>
            <?php foreach ($sections as $i => $s): ?>
            <a href="#section-<?= $i ?>" class="theory-nav-link" data-section="<?= $i ?>"><?= Sanitizer::html($s['title']) ?></a>
            <?php endforeach; ?>
            <div class="theory-meta">
                <div>📖 ~<?= max(3, count($sections) * 3) ?> min read</div>
                <div>📝 <?= count($sections) ?> sections</div>
            </div>
        </aside>

        <!-- Theory Content -->
        <article class="theory-content" id="theoryContent">
            <div class="module-header-card">
                <span class="badge badge-<?= match($module['difficulty']) { 'intermediate' => 'warning', 'advanced' => 'danger', default => 'success' } ?>">
                    <?= Sanitizer::html(ucfirst($module['difficulty'])) ?>
                </span>
                <h1><?= Sanitizer::html($module['title']) ?></h1>
                <p><?= Sanitizer::html($module['description'] ?? '') ?></p>
            </div>

            <?php foreach ($sections as $i => $section): ?>
            <section id="section-<?= $i ?>" class="theory-section">
                <h2><?= Sanitizer::html($section['title']) ?></h2>
                <div class="theory-body"><?= $section['content'] ?></div>
            </section>
            <?php endforeach; ?>

            <!-- Completion Actions -->
            <div class="theory-actions" id="theoryActions">
                <?php if (!$progress || !$progress['theory_read']): ?>
                <button class="btn btn-primary btn-lg" id="markReadBtn" onclick="markTheoryRead('<?= Sanitizer::html($module['slug']) ?>')">
                    ✅ Mark as Read
                </button>
                <?php else: ?>
                <div class="completed-badge">✅ Theory Completed</div>
                <?php endif; ?>

                <div class="action-links">
                    <a href="<?= APP_URL ?>/module/<?= Sanitizer::html($module['slug']) ?>/quiz" class="btn btn-accent">❓ Take Quiz</a>
                    <?php if (!empty($module['lab_type']) && $module['lab_type'] !== 'none'): ?>
                    <a href="<?= APP_URL ?>/module/<?= Sanitizer::html($module['slug']) ?>/lab" class="btn btn-outline">🔬 Open Lab</a>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    </div>
</div>

<script>
// Reading progress bar
const content = document.getElementById('theoryContent');
const fill = document.getElementById('readingProgressFill');
window.addEventListener('scroll', function() {
    const rect = content.getBoundingClientRect();
    const scrolled = Math.min(100, Math.max(0, (-rect.top / (rect.height - window.innerHeight)) * 100));
    fill.style.width = scrolled + '%';
});

function markTheoryRead(slug) {
    const btn = document.getElementById('markReadBtn');
    btn.disabled = true;
    btn.textContent = '⏳ Saving...';
    
    const formData = new FormData();
    formData.append('csrf_token', '<?= $csrfToken ?>');
    
    fetch('<?= APP_URL ?>/module/' + slug + '/complete', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            btn.textContent = '✅ Theory Completed';
            btn.classList.add('btn-success');
            showToast('success', 'Theory marked as read!');
        } else {
            btn.disabled = false;
            btn.textContent = '✅ Mark as Read';
            showToast('error', data.message || 'Failed to save');
        }
    })
    .catch(() => { btn.disabled = false; btn.textContent = '✅ Mark as Read'; });
}
</script>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
