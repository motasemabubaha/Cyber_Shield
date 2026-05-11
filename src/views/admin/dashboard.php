<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="page-header">
    <h1>🛡️ Admin Dashboard</h1>
    <p class="text-muted">Platform overview and statistics</p>
</div>
<div class="stats-grid">
    <div class="stat-card"><div class="stat-icon">👥</div><div class="stat-info"><div class="stat-value"><?= $totalUsers ?></div><div class="stat-label">Total Users</div></div></div>
    <div class="stat-card"><div class="stat-icon">🟢</div><div class="stat-info"><div class="stat-value"><?= $activeUsers ?></div><div class="stat-label">Active (7 days)</div></div></div>
    <div class="stat-card"><div class="stat-icon">📊</div><div class="stat-info"><div class="stat-value"><?= $avgPassRate ?>%</div><div class="stat-label">Quiz Pass Rate</div></div></div>
    <div class="stat-card"><div class="stat-icon">🏆</div><div class="stat-info"><div class="stat-value"><?= Sanitizer::html($mostAttempted['title'] ?? 'N/A') ?></div><div class="stat-label">Most Attempted</div></div></div>
</div>

<?php if ($mostFailed): ?>
<div class="alert alert-warning">⚠️ Most failed module: <strong><?= Sanitizer::html($mostFailed['title']) ?></strong> (<?= $mostFailed['failures'] ?> failures)</div>
<?php endif; ?>

<h2 class="section-title">Recent Lab Submissions</h2>
<div class="table-responsive">
    <table class="data-table">
        <thead><tr><th>User</th><th>Module</th><th>Lab Type</th><th>Score</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($recentSubmissions as $sub): ?>
        <tr>
            <td><?= Sanitizer::html($sub['username']) ?></td>
            <td><?= Sanitizer::html($sub['module_title']) ?></td>
            <td><span class="tag"><?= Sanitizer::html($sub['lab_type']) ?></span></td>
            <td><span class="badge <?= $sub['score'] >= 70 ? 'badge-success' : 'badge-warning' ?>"><?= $sub['score'] ?></span></td>
            <td class="text-muted"><?= date('M j, g:i A', strtotime($sub['submitted_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($recentSubmissions)): ?>
        <tr><td colspan="5" class="text-center text-muted">No submissions yet</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
