/**
 * SkillBridge — Client-Side Application JavaScript
 * Handles micro-interactions, alert auto-dismissal, confirmation dialogues, and client-side validations.
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Auto-dismiss flash alerts after 6 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            try {
                if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                } else {
                    alert.style.transition = 'opacity 0.4s ease';
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 400);
                }
            } catch (e) {
                // ignore
            }
        }, 6000);
    });

    // 2. Initialize Bootstrap tooltips if available
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }

    // 3. Password visibility toggle buttons
    const togglePasswordBtns = document.querySelectorAll('.toggle-password');
    togglePasswordBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-target');
            const targetInput = document.getElementById(targetId);
            if (targetInput) {
                const icon = this.querySelector('i');
                if (targetInput.type === 'password') {
                    targetInput.type = 'text';
                    if (icon) {
                        icon.classList.remove('bi-eye');
                        icon.classList.add('bi-eye-slash');
                    }
                } else {
                    targetInput.type = 'password';
                    if (icon) {
                        icon.classList.remove('bi-eye-slash');
                        icon.classList.add('bi-eye');
                    }
                }
            }
        });
    });

    // 4. File input client-side validation (PDF and 5MB limit)
    const resumeInputs = document.querySelectorAll('input[type="file"][data-max-size]');
    resumeInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            const file = this.files[0];
            const maxBytes = parseInt(this.getAttribute('data-max-size') || '5242880', 10);
            const feedbackEl = document.getElementById(this.id + '-feedback') || document.querySelector('.file-validation-msg');

            if (file) {
                // Check extension & MIME
                const ext = file.name.split('.').pop().toLowerCase();
                if (ext !== 'pdf') {
                    alert('Invalid file format. Only PDF documents (.pdf) are permitted.');
                    this.value = '';
                    if (feedbackEl) feedbackEl.textContent = 'Only PDF files are allowed.';
                    return;
                }

                if (file.size > maxBytes) {
                    const maxMB = (maxBytes / (1024 * 1024)).toFixed(0);
                    alert(`The selected file is too large (${(file.size / (1024 * 1024)).toFixed(2)} MB). Maximum allowed size is ${maxMB} MB.`);
                    this.value = '';
                    if (feedbackEl) feedbackEl.textContent = `File must be smaller than ${maxMB} MB.`;
                    return;
                }

                if (feedbackEl) {
                    feedbackEl.textContent = `Selected: ${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
                    feedbackEl.className = 'text-success small mt-1';
                }
            }
        });
    });

    // 5. Generic Confirmation for state-changing destructive actions
    const confirmActions = document.querySelectorAll('[data-confirm]');
    confirmActions.forEach(function (el) {
        el.addEventListener('click', function (e) {
            const message = this.getAttribute('data-confirm') || 'Are you sure you want to perform this action?';
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
    });
});
