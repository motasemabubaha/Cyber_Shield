<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="auth-container">
    <div class="matrix-bg" id="matrixBg"></div>
    <div class="auth-card">
        <div class="auth-logo">
            <img src="<?= APP_URL ?>/assets/img/logo.png" alt="CyberShield Academy">
            <h1><?= APP_NAME ?></h1>
            <p class="auth-subtitle">Secure your future in cybersecurity</p>
        </div>
        <form method="POST" action="<?= APP_URL ?>/login" class="auth-form" id="loginForm">
            <?= Auth::csrfField() ?>
            <div class="form-group floating">
                <input type="text" name="login" id="loginInput" required autocomplete="username" placeholder=" ">
                <label for="loginInput">Email or Username</label>
            </div>
            <div class="form-group floating">
                <input type="password" name="password" id="passwordInput" required autocomplete="current-password" placeholder=" ">
                <label for="passwordInput">Password</label>
                <button type="button" class="toggle-password" onclick="togglePassword('passwordInput')">👁️</button>
            </div>
            <button type="submit" class="btn btn-primary btn-block" id="loginBtn">
                <span class="btn-text">Sign In</span>
                <span class="btn-loader" style="display:none;">⏳</span>
            </button>
        </form>
        <div class="auth-footer">
            <p>Don't have an account? <a href="<?= APP_URL ?>/register">Create one</a></p>
        </div>
    </div>
</div>
<script>
document.getElementById('loginForm').addEventListener('submit', function() {
    const btn = document.getElementById('loginBtn');
    btn.querySelector('.btn-text').style.display = 'none';
    btn.querySelector('.btn-loader').style.display = 'inline';
    btn.disabled = true;
});
// Matrix rain animation
(function() {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const bg = document.getElementById('matrixBg');
    if (!bg) return;
    bg.appendChild(canvas);
    canvas.style.cssText = 'position:absolute;top:0;left:0;width:100%;height:100%;opacity:0.06;';
    function resize() { canvas.width = bg.offsetWidth; canvas.height = bg.offsetHeight; }
    resize();
    window.addEventListener('resize', resize);
    const cols = Math.floor(canvas.width / 14);
    const drops = new Array(cols).fill(1);
    const chars = '01アイウエオカキクケコサシスセソタチツテト';
    function draw() {
        ctx.fillStyle = 'rgba(10,10,11,0.05)';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#a855f7';
        ctx.font = '12px monospace';
        for (let i = 0; i < drops.length; i++) {
            const text = chars[Math.floor(Math.random() * chars.length)];
            ctx.fillText(text, i * 14, drops[i] * 14);
            if (drops[i] * 14 > canvas.height && Math.random() > 0.975) drops[i] = 0;
            drops[i]++;
        }
        requestAnimationFrame(draw);
    }
    draw();
})();
</script>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
