<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="page-header"><h1>📦 Manage Modules</h1><p class="text-muted">Module statistics and management</p></div>
<div class="table-responsive">
    <table class="data-table">
        <thead><tr><th>Order</th><th>Title</th><th>Category</th><th>Difficulty</th><th>Lab</th><th>Enrolled</th><th>Completed</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($modules as $m): ?>
        <tr>
            <td><?= $m['sort_order'] ?></td>
            <td><strong><?= Sanitizer::html($m['title']) ?></strong></td>
            <td><span class="tag"><?= Sanitizer::html($m['category'] ?? '') ?></span></td>
            <td><span class="badge badge-<?= match($m['difficulty']){'intermediate'=>'warning','advanced'=>'danger',default=>'success'} ?>"><?= ucfirst($m['difficulty']) ?></span></td>
            <td><?= $m['lab_type'] ?: '—' ?></td>
            <td><?= $m['enrolled_users'] ?? 0 ?></td>
            <td><?= $m['completed_users'] ?? 0 ?></td>
            <td><span class="badge <?= $m['is_active']?'badge-success':'badge-danger' ?>"><?= $m['is_active']?'Active':'Inactive' ?></span></td>
            <td class="action-btns">
                <button class="btn btn-xs <?= $m['is_active']?'btn-warning':'btn-success' ?>" onclick="toggleModule(<?=$m['id']?>)"><?= $m['is_active']?'Disable':'Enable' ?></button>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<script>
function toggleModule(id) {
    const fd = new FormData();
    fd.append('csrf_token', '<?= $csrfToken ?>');
    fd.append('module_id', id);
    fd.append('action', 'toggle');
    fetch('<?= APP_URL ?>/admin/modules', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(d => { if (d.success) { showToast('success', 'Module updated'); setTimeout(() => location.reload(), 1000); } else showToast('error', d.message); })
    .catch(() => showToast('error', 'Network error'));
}
</script>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
