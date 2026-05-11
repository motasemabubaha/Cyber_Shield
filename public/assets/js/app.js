/**
 * CyberShield Academy - Main JavaScript
 * Handles UI interactions, toasts, sidebar, and animations
 */

// ─── Sidebar Toggle ─────────────────────────────────────────────────
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const main = document.getElementById('mainContent');
    if (sidebar) {
        sidebar.classList.toggle('open');
        if (overlay) overlay.classList.toggle('visible');
    }
}

// ─── User Dropdown ──────────────────────────────────────────────────
function toggleUserMenu() {
    const dropdown = document.getElementById('userDropdown');
    if (dropdown) dropdown.classList.toggle('visible');
}
document.addEventListener('click', function(e) {
    const dropdown = document.getElementById('userDropdown');
    if (dropdown && !e.target.closest('.user-menu')) {
        dropdown.classList.remove('visible');
    }
});

// ─── Toast Notification System ──────────────────────────────────────
function showToast(type, message, duration = 4000) {
    const container = document.querySelector('.main-content') || document.querySelector('.auth-main') || document.body;
    const toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
    toast.innerHTML = '<span class="toast-icon">' + (icons[type] || 'ℹ️') + '</span>' +
        '<span class="toast-message">' + escapeHtml(message) + '</span>' +
        '<button class="toast-close" onclick="this.parentElement.remove()">×</button>';
    
    // Insert at top of container
    if (container.firstChild) {
        container.insertBefore(toast, container.firstChild);
    } else {
        container.appendChild(toast);
    }
    
    requestAnimationFrame(() => toast.classList.add('toast-visible'));
    setTimeout(() => {
        toast.classList.remove('toast-visible');
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ─── Password Toggle ────────────────────────────────────────────────
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    if (input) {
        input.type = input.type === 'password' ? 'text' : 'password';
    }
}

// ─── Progress Ring Animation ────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    // Animate progress rings
    document.querySelectorAll('.progress-ring').forEach(ring => {
        const pct = ring.getAttribute('data-percent') || 0;
        const fill = ring.querySelector('.ring-fill');
        if (fill) {
            setTimeout(() => {
                fill.style.strokeDasharray = pct + ', 100';
            }, 300);
        }
    });

    // Animate progress bars
    document.querySelectorAll('.progress-bar-fill').forEach(bar => {
        const pct = bar.getAttribute('data-percent') || bar.style.width;
        bar.style.width = '0%';
        setTimeout(() => {
            bar.style.width = pct;
        }, 300);
    });

    // Animate stat values
    document.querySelectorAll('.stat-value').forEach(el => {
        const text = el.textContent;
        const num = parseInt(text);
        if (!isNaN(num) && num > 0 && !text.includes('/') && !text.includes('%') && !text.includes(',')) {
            animateValue(el, 0, num, 1000);
        }
    });

    // Auto-dismiss flash toasts
    const flashToast = document.getElementById('flashToast');
    if (flashToast) {
        setTimeout(() => flashToast.classList.add('toast-visible'), 100);
        setTimeout(() => {
            flashToast.classList.remove('toast-visible');
            setTimeout(() => flashToast.remove(), 300);
        }, 5000);
    }
});

// ─── Number Animation ───────────────────────────────────────────────
function animateValue(element, start, end, duration) {
    const range = end - start;
    const startTime = performance.now();
    
    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3); // ease-out cubic
        const current = Math.round(start + range * eased);
        element.textContent = current;
        if (progress < 1) {
            requestAnimationFrame(update);
        } else {
            element.textContent = end;
        }
    }
    
    requestAnimationFrame(update);
}

// ─── Upload Zone Enhancements ───────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.upload-zone').forEach(zone => {
        zone.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });
        zone.addEventListener('dragleave', function() {
            this.classList.remove('dragover');
        });
        zone.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
        });
    });
});

// ─── Smooth Scroll for Theory Nav ──────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.theory-nav-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            // Highlight active
            document.querySelectorAll('.theory-nav-link').forEach(l => l.classList.remove('active'));
            this.classList.add('active');
        });
    });
});
