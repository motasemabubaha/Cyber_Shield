<?php declare(strict_types=1); ?>
    </main>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
    <?php if (isset($flash) && $flash): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toast = document.getElementById('flashToast');
            if (toast) {
                setTimeout(() => toast.classList.add('toast-visible'), 100);
                setTimeout(() => { toast.classList.remove('toast-visible'); setTimeout(() => toast.remove(), 300); }, 5000);
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
