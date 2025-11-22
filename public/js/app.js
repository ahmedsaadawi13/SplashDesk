// FILE: /public/js/app.js
// SplashDesk - Main JavaScript

document.addEventListener('DOMContentLoaded', function() {

    // Auto-hide flash messages after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(function() {
                alert.remove();
            }, 500);
        }, 5000);
    });

    // Confirm delete actions
    const deleteButtons = document.querySelectorAll('[data-confirm]');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm');
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
    });

    // Search functionality
    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const form = this.closest('form');
                if (form) {
                    form.submit();
                }
            }
        });
    }

    // Toggle internal note checkbox
    const internalNoteCheckbox = document.getElementById('internal_note');
    if (internalNoteCheckbox) {
        internalNoteCheckbox.addEventListener('change', function() {
            const messageType = document.getElementById('message_type');
            if (messageType) {
                messageType.value = this.checked ? 'internal_note' : 'reply';
            }
        });
    }

    // Auto-resize textareas
    const textareas = document.querySelectorAll('textarea[data-auto-resize]');
    textareas.forEach(function(textarea) {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
    });

    // Status color coding
    function updateStatusColors() {
        const statusBadges = document.querySelectorAll('[data-status]');
        statusBadges.forEach(function(badge) {
            const status = badge.getAttribute('data-status');
            badge.classList.add('badge-' + status);
        });
    }
    updateStatusColors();

    // Priority color coding
    function updatePriorityColors() {
        const priorityBadges = document.querySelectorAll('[data-priority]');
        priorityBadges.forEach(function(badge) {
            const priority = badge.getAttribute('data-priority');
            badge.classList.add('badge-' + priority);
        });
    }
    updatePriorityColors();

    // Simple client-side form validation
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;

            requiredFields.forEach(function(field) {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#e3342f';
                } else {
                    field.style.borderColor = '';
                }
            });

            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields');
                return false;
            }
        });
    });

    // Email validation
    function validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    const emailInputs = document.querySelectorAll('input[type="email"]');
    emailInputs.forEach(function(input) {
        input.addEventListener('blur', function() {
            if (this.value && !validateEmail(this.value)) {
                this.style.borderColor = '#e3342f';
            } else {
                this.style.borderColor = '';
            }
        });
    });
});

// Helper function to format dates
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
}

// Helper function for AJAX requests (future use)
function ajax(url, method, data, callback) {
    const xhr = new XMLHttpRequest();
    xhr.open(method, url, true);
    xhr.setRequestHeader('Content-Type', 'application/json');

    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    callback(null, response);
                } catch (e) {
                    callback(e, null);
                }
            } else {
                callback(new Error('Request failed'), null);
            }
        }
    };

    xhr.send(JSON.stringify(data));
}
