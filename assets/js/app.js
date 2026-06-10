document.addEventListener('DOMContentLoaded', function() {
    var themeKey = 'hostel-theme';
    var root = document.body;
    var savedTheme = localStorage.getItem(themeKey) || 'light';

    function applyTheme(theme) {
        root.setAttribute('data-theme', theme);
        localStorage.setItem(themeKey, theme);
        var toggle = document.getElementById('themeToggle');
        if (toggle) {
            toggle.textContent = theme === 'dark' ? 'Light Theme' : 'Dark Theme';
        }
    }

    applyTheme(savedTheme);

    var themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            applyTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
        });
    }

    // Auto-hide alerts after 5 seconds
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function() { alert.remove(); }, 500);
        }, 5000);
    });

    // Confirm delete actions
    var deleteLinks = document.querySelectorAll('[onclick*="confirm"]');
    deleteLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            if (!confirm(this.getAttribute('onclick').match(/confirm\(['"](.*?)['"]/)[1])) {
                e.preventDefault();
            }
        });
    });

    // Form validation feedback
    var inputs = document.querySelectorAll('input[required], select[required]');
    inputs.forEach(function(input) {
        input.addEventListener('invalid', function() {
            this.style.borderColor = '#e53e3e';
        });
        input.addEventListener('input', function() {
            this.style.borderColor = '#d1d5db';
        });
    });

    // Smooth scroll to form when editing
    if (window.location.hash) {
        var element = document.querySelector(window.location.hash);
        if (element) {
            element.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    if (window.location.pathname.indexOf('/modules/rooms.php') !== -1) {
        var roomForm = document.querySelector('.form-box');
        if (roomForm && new URLSearchParams(window.location.search).has('edit')) {
            roomForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    var roomSearch = document.getElementById('roomSearch');
    if (roomSearch) {
        roomSearch.addEventListener('input', function() {
            var rows = document.querySelectorAll('tbody tr[data-room-row]');
            var query = this.value.trim().toLowerCase();
            rows.forEach(function(row) {
                row.style.display = row.textContent.toLowerCase().indexOf(query) !== -1 ? '' : 'none';
            });
        });
    }
});

window.toggleEdit = function(id) {
    var row = document.getElementById('edit-' + id);
    if (row) {
        row.style.display = row.style.display === 'none' ? '' : 'none';
        if (row.style.display !== 'none') {
            row.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }
};
