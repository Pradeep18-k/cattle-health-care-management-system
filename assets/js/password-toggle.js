(function () {
    function createIcon(show) {
        if (show) {
            return '<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M1.5 12s4-7 10.5-7 10.5 7 10.5 7-4 7-10.5 7S1.5 12 1.5 12Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>';
        }

        return '<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M3 3l18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M10.6 5.2A10.9 10.9 0 0 1 12 5c6.5 0 10.5 7 10.5 7a18.8 18.8 0 0 1-3 3.8M6.4 6.8C3.3 8.9 1.5 12 1.5 12s4 7 10.5 7a10.4 10.4 0 0 0 4.2-.9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.9 9.9A3 3 0 0 0 14.1 14.1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>';
    }

    function updateButton(button, visible) {
        button.classList.toggle('is-visible', visible);
        button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
        button.setAttribute('aria-pressed', visible ? 'true' : 'false');
        button.title = visible ? 'Hide password' : 'Show password';
    }

    function toggleInput(button, input) {
        var visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        input.setAttribute('data-password-visible', visible ? 'true' : 'false');
        updateButton(button, visible);
        input.focus();
    }

    window.togglePasswordField = function (button) {
        var wrapper = button.closest('[data-password-toggle]');
        var input = wrapper ? wrapper.querySelector('input') : null;

        if (input) {
            toggleInput(button, input);
        }
    };

    function initPasswordToggle(wrapper) {
        var input = wrapper.querySelector('input');

        if (!input) {
            return;
        }

        var button = wrapper.querySelector('.password-toggle');

        if (!button) {
            button = document.createElement('button');
            button.type = 'button';
            button.className = 'password-toggle';
            wrapper.appendChild(button);
        }

        if (!button.querySelector('.password-icon')) {
            button.innerHTML = '<span class="password-icon password-icon-show">' + createIcon(true) + '</span><span class="password-icon password-icon-hide">' + createIcon(false) + '</span>';
        }

        updateButton(button, input.type === 'text');

        if (button.dataset.passwordToggleReady === 'true') {
            return;
        }

        if (!button.hasAttribute('onclick')) {
            button.addEventListener('click', function () {
                toggleInput(button, input);
            });
        }

        button.dataset.passwordToggleReady = 'true';
    }

    function init() {
        document.querySelectorAll('[data-password-toggle]').forEach(initPasswordToggle);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
