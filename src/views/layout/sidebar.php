<?php declare(strict_types=1); ?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="<?= APP_URL ?>/assets/img/logo.png" alt="CyberShield" class="sidebar-logo">
        <h2 class="sidebar-title">CyberShield</h2>
    </div>
    <nav class="sidebar-nav">
        <a href="<?= APP_URL ?>/dashboard" class="nav-item <?= ($pageTitle ?? '') === 'Dashboard' ? 'active' : '' ?>">
            <span class="nav-icon">📊</span>
            <span class="nav-text">Dashboard</span>
        </a>
        <a href="<?= APP_URL ?>/modules" class="nav-item <?= ($pageTitle ?? '') === 'Learning Modules' ? 'active' : '' ?>">
            <span class="nav-icon">📚</span>
            <span class="nav-text">Modules</span>
        </a>
        <a href="<?= APP_URL ?>/profile" class="nav-item <?= ($pageTitle ?? '') === 'Profile' ? 'active' : '' ?>">
            <span class="nav-icon">👤</span>
            <span class="nav-text">Profile</span>
        </a>
        <?php if (Auth::role() === 'admin'): ?>
        <div class="nav-divider"></div>
        <div class="nav-section-title">Administration</div>
        <a href="<?= APP_URL ?>/admin" class="nav-item <?= ($pageTitle ?? '') === 'Admin Dashboard' ? 'active' : '' ?>">
            <span class="nav-icon">🛡️</span>
            <span class="nav-text">Admin Panel</span>
        </a>
        <a href="<?= APP_URL ?>/admin/users" class="nav-item <?= ($pageTitle ?? '') === 'Manage Users' ? 'active' : '' ?>">
            <span class="nav-icon">👥</span>
            <span class="nav-text">Users</span>
        </a>
        <a href="<?= APP_URL ?>/admin/modules" class="nav-item <?= ($pageTitle ?? '') === 'Manage Modules' ? 'active' : '' ?>">
            <span class="nav-icon">📦</span>
            <span class="nav-text">Modules</span>
        </a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <span class="version">v<?= APP_VERSION ?></span>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
