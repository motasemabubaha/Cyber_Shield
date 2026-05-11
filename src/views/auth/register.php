<?php declare(strict_types=1); ?>
<?php
$errors = $_SESSION['register_errors'] ?? [];
$old = $_SESSION['register_old'] ?? [];
unset($_SESSION['register_errors'], $_SESSION['register_old']);
?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="auth-container">
    <div class="matrix-bg" id="matrixBg"></div>
    <div class="auth-card">
        <div class="auth-logo">
            <img src="<?= APP_URL ?>/assets/img/logo.png" alt="CyberShield Academy">
            <h1>Join the Academy</h1>
            <p class="auth-subtitle">Start your cybersecurity journey</p>
        </div>
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul><?php foreach ($errors as $e): ?><li><?= Sanitizer::html($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>
        <form method="POST" action="<?= APP_URL ?>/register" class="auth-form" id="registerForm">
            <?= Auth::csrfField() ?>
            <div class="form-group floating">
                <input type="text" name="username" id="usernameInput" required minlength="3" maxlength="30" pattern="[a-zA-Z0-9_]+" value="<?= Sanitizer::html($old['username'] ?? '') ?>" placeholder=" ">
                <label for="usernameInput">Username</label>
            </div>
            <div class="form-group floating">
                <input type="email" name="email" id="emailInput" required value="<?= Sanitizer::html($old['email'] ?? '') ?>" placeholder=" ">
                <label for="emailInput">Email Address</label>
            </div>
            <div class="form-group floating">
                <input type="password" name="password" id="regPasswordInput" required minlength="8" placeholder=" ">
                <label for="regPasswordInput">Password</label>
                <button type="button" class="toggle-password" onclick="togglePassword('regPasswordInput')">👁️</button>
            </div>
            <div class="password-strength" id="passwordStrength">
                <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                <span class="strength-text" id="strengthText">Enter a password</span>
            </div>
            <div class="form-group floating">
                <input type="password" name="confirm_password" id="confirmPasswordInput" required minlength="8" placeholder=" ">
                <label for="confirmPasswordInput">Confirm Password</label>
            </div>
            <button type="submit" class="btn btn-primary btn-block" id="registerBtn">
                <span class="btn-text">Create Account</span>
                <span class="btn-loader" style="display:none;">⏳</span>
            </button>
        </form>
        <div class="auth-footer">
            <p>Already have an account? <a href="<?= APP_URL ?>/login">Sign in</a></p>
        </div>
    </div>
</div>
<script>
// Password strength meter
document.getElementById('regPasswordInput').addEventListener('input', function() {
    const pw = this.value;
    let score = 0;
    if (pw.length >= 8) score++;
    if (pw.length >= 12) score++;
    if (/[A-Z]/.test(pw)) score++;
    if (/[0-9]/.test(pw)) score++;
    if (/[^A-Za-z0-9]/.test(pw)) score++;
    const fill = document.getElementById('strengthFill');
    const text = document.getElementById('strengthText');
    const pct = (score / 5) * 100;
    fill.style.width = pct + '%';
    const labels = ['Very Weak', 'Weak', 'Fair', 'Strong', 'Very Strong'];
    const colors = ['#ef4444', '#ef4444', '#f59e0b', '#10b981', '#a855f7'];
    text.textContent = labels[Math.max(0, score - 1)] || 'Enter a password';
    fill.style.background = colors[Math.max(0, score - 1)] || '#666';
});
document.getElementById('registerForm').addEventListener('submit', function() {
    const btn = document.getElementById('registerBtn');
    btn.querySelector('.btn-text').style.display = 'none';
    btn.querySelector('.btn-loader').style.display = 'inline';
    btn.disabled = true;
});
// Matrix rain
(function() {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const bg = document.getElementById('matrixBg');
    if (!bg) return;
    bg.appendChild(canvas);
    canvas.style.cssText = 'position:absolute;top:0;left:0;width:100%;height:100%;opacity:0.06;';
    function resize() { canvas.width = bg.offsetWidth; canvas.height = bg.offsetHeight; }
    resize(); window.addEventListener('resize', resize);
    const cols = Math.floor(canvas.width / 14);
    const drops = new Array(cols).fill(1);
    const chars = '01アイウエオカキクケコ';
    function draw() {
        ctx.fillStyle = 'rgba(10,10,11,0.05)'; ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#a855f7'; ctx.font = '12px monospace';
        for (let i = 0; i < drops.length; i++) {
            ctx.fillText(chars[Math.floor(Math.random() * chars.length)], i * 14, drops[i] * 14);
            if (drops[i] * 14 > canvas.height && Math.random() > 0.975) drops[i] = 0;
            drops[i]++;
        }
        requestAnimationFrame(draw);
    }
    draw();
})();
</script>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
