<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="page-header"><h1>👥 Manage Users</h1><p class="text-muted">View and manage platform users</p></div>
<div class="table-responsive">
    <table class="data-table">
        <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Points</th><th>Modules</th><th>Last Login</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
        <tr id="user-row-<?= $u['id'] ?>">
            <td><?= $u['id'] ?></td>
            <td><strong><?= Sanitizer::html($u['username']) ?></strong></td>
            <td><?= Sanitizer::html($u['email']) ?></td>
            <td><span class="badge <?= $u['role']==='admin'?'badge-accent':'badge-info' ?>"><?= ucfirst($u['role']) ?></span></td>
            <td>⚡ <?= $u['total_points'] ?></td>
            <td><?= $u['modules_completed'] ?></td>
            <td class="text-muted"><?= $u['last_login'] ? date('M j, g:i A', strtotime($u['last_login'])) : 'Never' ?></td>
            <td class="action-btns">
                <?php if ((int)$u['id'] !== Auth::userId()): ?>
                <?php if ($u['locked_until'] && strtotime($u['locked_until']) > time()): ?>
                <button class="btn btn-xs btn-success" onclick="userAction(<?=$u['id']?>,'unlock')">Unlock</button>
                <?php else: ?>
                <button class="btn btn-xs btn-danger" onclick="userAction(<?=$u['id']?>,'lock')">Lock</button>
                <?php endif; ?>
                <?php if ($u['role']==='student'): ?>
                <button class="btn btn-xs btn-accent" onclick="userAction(<?=$u['id']?>,'promote')">Promote</button>
                <?php else: ?>
                <button class="btn btn-xs btn-outline" onclick="userAction(<?=$u['id']?>,'demote')">Demote</button>
                <?php endif; ?>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
    <a href="<?= APP_URL ?>/admin/users?page=<?= $i ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>
<script>
function userAction(id, action) {
    if (!confirm('Are you sure?')) return;
    const fd = new FormData();
    fd.append('csrf_token', '<?= $csrfToken ?>');
    fd.append('user_id', id);
    fd.append('action', action);
    fetch('<?= APP_URL ?>/admin/users', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(d => { if (d.success) { showToast('success', 'Action completed'); setTimeout(() => location.reload(), 1000); } else showToast('error', d.message); })
    .catch(() => showToast('error', 'Network error'));
}
</script>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
