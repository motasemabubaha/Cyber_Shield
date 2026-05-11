<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CyberShield Academy - Learn cybersecurity through interactive modules, quizzes, and hands-on labs.">
    <title><?= Sanitizer::html($pageTitle ?? 'Home') ?> | <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <link rel="icon" href="<?= APP_URL ?>/assets/img/logo.png" type="image/png">
</head>
<body>
    <?php if (Auth::isLoggedIn()): ?>
    <!-- Top Navbar -->
    <nav class="top-navbar" id="topNavbar">
        <button class="hamburger" id="hamburgerBtn" onclick="toggleSidebar()">
            <span></span><span></span><span></span>
        </button>
        <div class="navbar-brand">
            <img src="<?= APP_URL ?>/assets/img/logo.png" alt="Logo" class="navbar-logo">
            <span class="navbar-title"><?= APP_NAME ?></span>
        </div>
        <div class="navbar-right">
            <div class="points-badge" title="Total Points">
                <span class="points-icon">⚡</span>
                <span id="userPoints"><?= Sanitizer::html((string)($_SESSION['total_points'] ?? '0')) ?></span> pts
            </div>
            <div class="user-menu">
                <div class="user-avatar" onclick="toggleUserMenu()">
                    <?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?>
                </div>
                <div class="user-dropdown" id="userDropdown">
                    <div class="dropdown-header">
                        <strong><?= Sanitizer::html($_SESSION['username'] ?? '') ?></strong>
                        <small><?= Sanitizer::html(ucfirst($_SESSION['role'] ?? 'student')) ?></small>
                    </div>
                    <a href="<?= APP_URL ?>/profile">👤 Profile</a>
                    <?php if (Auth::role() === 'admin'): ?>
                    <a href="<?= APP_URL ?>/admin">🛡️ Admin Panel</a>
                    <?php endif; ?>
                    <a href="<?= APP_URL ?>/logout" class="logout-link">🚪 Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <?php require APP_ROOT . '/src/views/layout/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
    <?php else: ?>
    <main class="auth-main">
    <?php endif; ?>

    <!-- Flash Messages -->
    <?php $flash = Auth::getFlash(); ?>
    <?php if ($flash): ?>
    <div class="toast toast-<?= Sanitizer::html($flash['type']) ?>" id="flashToast">
        <span class="toast-icon"><?= match($flash['type']) { 'success' => '✅', 'error' => '❌', 'warning' => '⚠️', default => 'ℹ️' } ?></span>
        <span class="toast-message"><?= Sanitizer::html($flash['message']) ?></span>
        <button class="toast-close" onclick="this.parentElement.remove()">×</button>
    </div>
    <?php endif; ?>
