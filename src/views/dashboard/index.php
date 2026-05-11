<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="page-header">
    <h1>Welcome back, <span class="text-accent"><?= Sanitizer::html($user['username']) ?></span></h1>
    <p class="text-muted">Track your progress & continue learning</p>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">⚡</div>
        <div class="stat-info">
            <div class="stat-value"><?= Sanitizer::html((string)$user['total_points']) ?></div>
            <div class="stat-label">Total Points</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📚</div>
        <div class="stat-info">
            <div class="stat-value"><?= $completedCount ?>/<?= $totalModules ?></div>
            <div class="stat-label">Modules Completed</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🏆</div>
        <div class="stat-info">
            <div class="stat-value"><?= count($earnedBadges) ?></div>
            <div class="stat-label">Badges Earned</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📈</div>
        <div class="stat-info">
            <div class="stat-value"><?= $completionPct ?>%</div>
            <div class="stat-label">Overall Progress</div>
        </div>
    </div>
</div>

<!-- Overall Progress Bar -->
<div class="progress-overview">
    <div class="progress-bar-container">
        <div class="progress-bar-fill" style="width: <?= $completionPct ?>%;" data-percent="<?= $completionPct ?>"></div>
    </div>
</div>

<!-- Module Progress Grid -->
<h2 class="section-title">Your Modules</h2>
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
        <p class="module-desc"><?= Sanitizer::html(substr($m['description'] ?? '', 0, 100)) ?>...</p>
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

<!-- Badges Section -->
<h2 class="section-title">Achievements</h2>
<div class="badges-grid">
    <?php foreach ($badges as $badge): ?>
    <div class="badge-card <?= $badge['earned_at'] ? 'earned' : 'locked' ?>">
        <div class="badge-icon"><?= Sanitizer::html($badge['icon'] ?? '🔒') ?></div>
        <div class="badge-name"><?= Sanitizer::html($badge['name']) ?></div>
        <div class="badge-desc"><?= Sanitizer::html($badge['description'] ?? '') ?></div>
        <?php if ($badge['earned_at']): ?>
        <div class="badge-date">Earned: <?= date('M j, Y', strtotime($badge['earned_at'])) ?></div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<!-- Leaderboard -->
<h2 class="section-title">Leaderboard</h2>
<div class="leaderboard">
    <?php foreach ($leaderboard as $i => $leader): ?>
    <div class="leaderboard-row <?= $leader['id'] === $user['id'] ? 'current-user' : '' ?>">
        <span class="rank">#<?= $i + 1 ?></span>
        <span class="leader-avatar"><?= strtoupper(substr($leader['username'], 0, 1)) ?></span>
        <span class="leader-name"><?= Sanitizer::html($leader['username']) ?></span>
        <span class="leader-points">⚡ <?= $leader['total_points'] ?></span>
    </div>
    <?php endforeach; ?>
</div>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
