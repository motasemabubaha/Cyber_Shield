<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="page-header">
    <h1>📚 Learning Modules</h1>
    <p class="text-muted">Master cybersecurity through structured learning paths</p>
</div>
<div class="module-grid">
    <?php foreach ($modules as $m): ?>
    <?php
        $p = $progressMap[$m['id']] ?? null;
        $theoryDone = (bool)($p['theory_read'] ?? 0);
        $quizDone = (bool)($p['quiz_passed'] ?? 0);
        $labDone = (bool)($p['lab_completed'] ?? 0);
        $hasLab = !empty($m['lab_type']) && $m['lab_type'] !== 'none';
        $steps = 2 + ($hasLab ? 1 : 0);
        $done = (int)$theoryDone + (int)$quizDone + ($hasLab ? (int)$labDone : 0);
        $pct = $steps > 0 ? round(($done / $steps) * 100) : 0;
        $isComplete = !empty($p['completed_at']);
        $diffClass = match($m['difficulty']) { 'intermediate' => 'badge-warning', 'advanced' => 'badge-danger', default => 'badge-success' };
    ?>
    <div class="module-card <?= $isComplete ? 'completed' : '' ?>">
        <div class="module-card-header">
            <span class="badge <?= $diffClass ?>"><?= Sanitizer::html(ucfirst($m['difficulty'])) ?></span>
            <span class="module-points">⚡ <?= $m['points_reward'] ?> pts</span>
        </div>
        <h3 class="module-title"><?= Sanitizer::html($m['title']) ?></h3>
        <p class="module-desc"><?= Sanitizer::html(substr($m['description'] ?? '', 0, 120)) ?>...</p>
        <div class="module-tags">
            <span class="tag"><?= Sanitizer::html($m['category'] ?? '') ?></span>
            <?php if ($hasLab): ?><span class="tag tag-lab">🔬 Lab</span><?php endif; ?>
        </div>
        <div class="module-progress">
            <div class="progress-ring" data-percent="<?= $pct ?>">
                <svg viewBox="0 0 36 36">
                    <path class="ring-bg" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
                    <path class="ring-fill" stroke-dasharray="<?= $pct ?>, 100" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
                </svg>
                <span class="ring-text"><?= $pct ?>%</span>
            </div>
            <div class="progress-steps">
                <div class="step <?= $theoryDone ? 'done' : '' ?>">📖 Theory</div>
                <div class="step <?= $quizDone ? 'done' : '' ?>">❓ Quiz</div>
                <?php if ($hasLab): ?>
                <div class="step <?= $labDone ? 'done' : '' ?>">🔬 Lab</div>
                <?php endif; ?>
            </div>
        </div>
        <a href="<?= APP_URL ?>/module/<?= Sanitizer::html($m['slug']) ?>" class="btn btn-primary btn-sm btn-block">
            <?= $isComplete ? '✅ Review' : ($pct > 0 ? '▶ Continue' : '🚀 Start') ?>
        </a>
    </div>
    <?php endforeach; ?>
</div>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
