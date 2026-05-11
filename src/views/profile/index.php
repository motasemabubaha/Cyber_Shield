<?php declare(strict_types=1); ?>
<?php
Auth::check();
$userId = Auth::userId();
$userModel = new User();
$progressModel = new Progress();
$user = $userModel->findById($userId);
$completedCount = $progressModel->countCompleted($userId);
$badges = $progressModel->getUserBadges($userId);
$allBadges = $progressModel->getAllBadgesWithStatus($userId);
$pageTitle = 'Profile';
?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="profile-container">
    <div class="profile-card">
        <div class="profile-avatar-large"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
        <h1><?= Sanitizer::html($user['username']) ?></h1>
        <p class="text-muted"><?= Sanitizer::html($user['email']) ?></p>
        <span class="badge badge-accent"><?= ucfirst($user['role']) ?></span>
    </div>
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon">⚡</div><div class="stat-info"><div class="stat-value"><?= $user['total_points'] ?></div><div class="stat-label">Points</div></div></div>
        <div class="stat-card"><div class="stat-icon">📚</div><div class="stat-info"><div class="stat-value"><?= $completedCount ?></div><div class="stat-label">Modules Done</div></div></div>
        <div class="stat-card"><div class="stat-icon">🏆</div><div class="stat-info"><div class="stat-value"><?= count($badges) ?></div><div class="stat-label">Badges</div></div></div>
        <div class="stat-card"><div class="stat-icon">📅</div><div class="stat-info"><div class="stat-value"><?= date('M j, Y', strtotime($user['created_at'])) ?></div><div class="stat-label">Member Since</div></div></div>
    </div>
    <h2 class="section-title">Badges</h2>
    <div class="badges-grid">
        <?php foreach ($allBadges as $b): ?>
        <div class="badge-card <?= $b['earned_at'] ? 'earned' : 'locked' ?>">
            <div class="badge-icon"><?= Sanitizer::html($b['icon'] ?? '🔒') ?></div>
            <div class="badge-name"><?= Sanitizer::html($b['name']) ?></div>
            <div class="badge-desc"><?= Sanitizer::html($b['description'] ?? '') ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
