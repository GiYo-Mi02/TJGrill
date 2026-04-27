/**
 * TJ Grill — Shared Auth JS (Login & Register)
 */

function val(id) {
    return document.getElementById(id).value.trim();
}

function showFieldError(id, msg) {
    const el = document.getElementById(id);
    if (!el) return;
    el.querySelector('span').textContent = msg;
    el.classList.add('visible');
    const input = el.closest('.form-group').querySelector('.form-input');
    if (input) input.classList.add('error');
}

function clearErrors() {
    document.querySelectorAll('.field-error').forEach(e => {
        e.classList.remove('visible');
        e.querySelector('span').textContent = '';
    });
    document.querySelectorAll('.form-input').forEach(e => e.classList.remove('error'));
    const ge = document.getElementById('globalError');
    if (ge) ge.classList.remove('visible');
}

function showGlobalError(msg) {
    const el = document.getElementById('globalError');
    const txt = document.getElementById('globalErrorText');
    if (el && txt) {
        txt.textContent = msg;
        el.classList.add('visible');
    }
}

function setLoading(loading) {
    const btn = document.getElementById('submitBtn');
    if (!btn) return;
    if (loading) {
        btn.classList.add('loading');
        btn.disabled = true;
    } else {
        btn.classList.remove('loading');
        btn.disabled = false;
    }
}

function initEmbers() {
    const bg = document.getElementById('fireBg');
    if (!bg) return;
    for (let i = 0; i < 20; i++) {
        const e = document.createElement('div');
        e.className = 'ember';
        e.style.left = Math.random() * 100 + '%';
        e.style.bottom = '-10px';
        e.style.animationDuration = (4 + Math.random() * 6) + 's';
        e.style.animationDelay = Math.random() * 5 + 's';
        const sz = (2 + Math.random() * 4) + 'px';
        e.style.width = sz;
        e.style.height = sz;
        bg.appendChild(e);
    }
}

function initPasswordToggles() {
    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', function () {
            const input = this.closest('.input-wrapper').querySelector('.form-input');
            const icon = this.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    });
}
