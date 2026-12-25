
/* =====================================================
   MOODIFY - MAIN JAVASCRIPT
   Daily Motivation & Mood-Based Quotes
===================================================== */

'use strict';

/* =====================================================
   APPLICATION CONFIGURATION
===================================================== */

const MOODIFY = {
    baseUrl: 'http://localhost/moodify',

    endpoints: {
        favorite: 'ajax/favorite.php',
        theme: 'ajax/theme.php'
    },

    csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || ''
};


/* =====================================================
   HELPER FUNCTIONS
===================================================== */

/**
 * Build application URLs.
 */
function appUrl(path = '') {
    return `${MOODIFY.baseUrl}/${String(path).replace(/^\/+/, '')}`;
}


/**
 * Get the current CSRF token.
 */
function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content
        || MOODIFY.csrfToken;
}


/**
 * Display notification messages.
 */
function showNotification(message, type = 'success') {

    const containerId = 'moodify-notification-container';

    let container = document.getElementById(containerId);

    if (!container) {

        container = document.createElement('div');

        container.id = containerId;

        container.className = 'toast-container position-fixed top-0 end-0 p-3';

        container.style.zIndex = '1090';

        document.body.appendChild(container);
    }

    const allowedTypes = [
        'success',
        'danger',
        'warning',
        'info'
    ];

    if (!allowedTypes.includes(type)) {
        type = 'info';
    }

    const toast = document.createElement('div');

    toast.className = `toast align-items-center text-bg-${type} border-0`;

    toast.setAttribute('role', 'alert');

    toast.setAttribute('aria-live', 'assertive');

    toast.setAttribute('aria-atomic', 'true');

    const row = document.createElement('div');

    row.className = 'd-flex';

    const body = document.createElement('div');

    body.className = 'toast-body';

    body.textContent = message;

    const closeButton = document.createElement('button');

    closeButton.type = 'button';

    closeButton.className = 'btn-close btn-close-white me-2 m-auto';

    closeButton.setAttribute('data-bs-dismiss', 'toast');

    closeButton.setAttribute('aria-label', 'Close');

    row.appendChild(body);

    row.appendChild(closeButton);

    toast.appendChild(row);

    container.appendChild(toast);

    if (window.bootstrap && bootstrap.Toast) {

        const toastInstance = new bootstrap.Toast(toast, {
            delay: 3500
        });

        toastInstance.show();

        toast.addEventListener('hidden.bs.toast', () => {
            toast.remove();
        });

    } else {

        toast.classList.add('show');

        setTimeout(() => {
            toast.remove();
        }, 3500);
    }
}


/* =====================================================
   COPY QUOTE FUNCTIONALITY
===================================================== */

/**
 * Copy text to clipboard.
 */
async function copyQuote(text) {

    try {

        if (navigator.clipboard && window.isSecureContext) {

            await navigator.clipboard.writeText(text);

        } else {

            const textarea = document.createElement('textarea');

            textarea.value = text;

            textarea.style.position = 'fixed';

            textarea.style.opacity = '0';

            document.body.appendChild(textarea);

            textarea.select();

            const successful = document.execCommand('copy');

            textarea.remove();

            if (!successful) {
                throw new Error('Copy operation failed.');
            }
        }

        showNotification('Quote copied to clipboard!', 'success');

        return true;

    } catch (error) {

        console.error('MOODIFY clipboard error:', error);

        showNotification(
            'Unable to copy the quote. Please try again.',
            'danger'
        );

        return false;
    }
}


/**
 * Handle copy buttons.
 */
document.addEventListener('click', async function (event) {

    const button = event.target.closest('.copy-quote-btn');

    if (!button) {
        return;
    }

    const text = button.dataset.copyText || '';

    if (!text) {

        showNotification('There is no quote to copy.', 'warning');

        return;
    }

    await copyQuote(text);
});


/* =====================================================
   AJAX FAVOURITE FUNCTIONALITY
===================================================== */

/**
 * Add or remove a quote from favourites.
 */
async function toggleFavorite(button) {

    const quoteId = Number.parseInt(button.dataset.quoteId, 10);

    if (!Number.isInteger(quoteId) || quoteId < 1) {

        showNotification('Invalid quote selected.', 'danger');

        return;
    }

    if (button.disabled) {
        return;
    }

    const originalContent = button.innerHTML;

    button.disabled = true;

    button.classList.add('opacity-75');

    try {

        const response = await fetch(appUrl(MOODIFY.endpoints.favorite), {

            method: 'POST',

            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': getCsrfToken()
            },

            credentials: 'same-origin',

            body: JSON.stringify({
                quote_id: quoteId
            })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {

            throw new Error(
                result.message || 'Unable to update favourites.'
            );
        }

        const isFavorite = Boolean(result.is_favorite);

        // Update button state.
        button.classList.toggle('active', isFavorite);

        button.setAttribute(
            'aria-pressed',
            isFavorite ? 'true' : 'false'
        );

        button.setAttribute(
            'aria-label',
            isFavorite ? 'Remove from favourites' : 'Add to favourites'
        );

        button.title = isFavorite
            ? 'Remove from favourites'
            : 'Add to favourites';

        // Update icon.
        const icon = button.querySelector('i');

        if (icon) {

            icon.classList.toggle('fas', isFavorite);

            icon.classList.toggle('far', !isFavorite);

            icon.classList.toggle('text-danger', isFavorite);
        }

        // Update visible favourite count, if present.
        const countElement = document.querySelector(
            '[data-favorite-count]'
        );

        if (countElement && result.favorite_count !== undefined) {

            countElement.textContent = result.favorite_count;
        }

        showNotification(
            result.message || (
                isFavorite
                    ? 'Added to favourites!'
                    : 'Removed from favourites!'
            ),
            'success'
        );

        // Remove a card from the favourites page when unfavourited.
        if (
            !isFavorite &&
            document.body.dataset.page === 'favorites'
        ) {

            const card = button.closest('[data-quote-card]');

            if (card) {
                card.remove();
            }
        }

    } catch (error) {

        console.error('MOODIFY favourite error:', error);

        showNotification(
            error.message || 'Something went wrong. Please try again.',
            'danger'
        );

        button.innerHTML = originalContent;

    } finally {

        button.disabled = false;

        button.classList.remove('opacity-75');
    }
}


/**
 * Listen for favourite button clicks.
 */
document.addEventListener('click', function (event) {

    const button = event.target.closest('.quote-favorite-btn');

    if (!button) {
        return;
    }

    event.preventDefault();

    toggleFavorite(button);
});


/* =====================================================
   THEME MANAGEMENT
===================================================== */

/**
 * Resolve the actual theme.
 */
function resolveTheme(theme) {

    if (theme === 'system') {

        return window.matchMedia &&
            window.matchMedia('(prefers-color-scheme: dark)').matches
                ? 'dark'
                : 'light';
    }

    return theme === 'dark' ? 'dark' : 'light';
}


/**
 * Apply a theme to the application.
 */
function applyTheme(theme) {

    const actualTheme = resolveTheme(theme);

    document.documentElement.setAttribute(
        'data-theme',
        actualTheme
    );

    document.documentElement.setAttribute(
        'data-theme-preference',
        theme
    );

    // Update theme selection buttons.
    document.querySelectorAll('[data-theme-option]').forEach(button => {

        const selected = button.dataset.themeOption === theme;

        button.classList.toggle('active', selected);

        button.setAttribute(
            'aria-pressed',
            selected ? 'true' : 'false'
        );
    });

    // Update the browser theme color.
    const themeColor = document.querySelector(
        'meta[name="theme-color"]'
    );

    if (themeColor) {

        themeColor.setAttribute(
            'content',
            actualTheme === 'dark' ? '#171421' : '#ffffff'
        );
    }
}


/**
 * Save the selected theme to the database.
 */
async function saveTheme(theme, button = null) {

    const allowedThemes = [
        'light',
        'dark',
        'system'
    ];

    if (!allowedThemes.includes(theme)) {

        showNotification('Invalid theme selected.', 'danger');

        return;
    }

    if (button) {
        button.disabled = true;
    }

    try {

        const response = await fetch(appUrl(MOODIFY.endpoints.theme), {

            method: 'POST',

            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': getCsrfToken()
            },

            credentials: 'same-origin',

            body: JSON.stringify({
                theme: theme
            })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {

            throw new Error(
                result.message || 'Unable to save theme.'
            );
        }

        applyTheme(result.theme || theme);

        showNotification(
            result.message || 'Theme updated successfully.',
            'success'
        );

    } catch (error) {

        console.error('MOODIFY theme error:', error);

        showNotification(
            error.message || 'Unable to update theme.',
            'danger'
        );

    } finally {

        if (button) {
            button.disabled = false;
        }
    }
}


/**
 * Handle theme selection.
 */
document.addEventListener('click', function (event) {

    const button = event.target.closest('[data-theme-option]');

    if (!button) {
        return;
    }

    event.preventDefault();

    const theme = button.dataset.themeOption;

    saveTheme(theme, button);
});


/**
 * Follow operating system theme changes.
 */
function initializeSystemTheme() {

    if (!window.matchMedia) {
        return;
    }

    const systemTheme = window.matchMedia(
        '(prefers-color-scheme: dark)'
    );

    systemTheme.addEventListener('change', function () {

        const preference = document.documentElement.getAttribute(
            'data-theme-preference'
        );

        if (preference === 'system') {

            applyTheme('system');
        }
    });
}


/* =====================================================
   PASSWORD VISIBILITY
===================================================== */

document.addEventListener('click', function (event) {

    const button = event.target.closest('[data-toggle-password]');

    if (!button) {
        return;
    }

    const targetId = button.dataset.togglePassword;

    const input = document.getElementById(targetId);

    if (!input) {
        return;
    }

    const isPassword = input.type === 'password';

    input.type = isPassword ? 'text' : 'password';

    const icon = button.querySelector('i');

    if (icon) {

        icon.classList.toggle('fa-eye', !isPassword);

        icon.classList.toggle('fa-eye-slash', isPassword);
    }

    button.setAttribute(
        'aria-label',
        isPassword ? 'Hide password' : 'Show password'
    );
});


/* =====================================================
   CONFIRMATION PROMPTS
===================================================== */

document.addEventListener('click', function (event) {

    const element = event.target.closest('[data-confirm]');

    if (!element) {
        return;
    }

    const message = element.dataset.confirm || 'Are you sure?';

    if (!window.confirm(message)) {

        event.preventDefault();

        event.stopPropagation();
    }
});


/* =====================================================
   CHARACTER COUNTER
===================================================== */

function initializeCharacterCounters() {

    document.querySelectorAll('[data-character-counter]').forEach(input => {

        const counterId = input.dataset.characterCounter;

        const counter = document.getElementById(counterId);

        if (!counter) {
            return;
        }

        const maxLength = Number.parseInt(
            input.getAttribute('maxlength') || '0',
            10
        );

        const updateCounter = function () {

            const currentLength = input.value.length;

            counter.textContent = maxLength > 0
                ? `${currentLength}/${maxLength}`
                : currentLength;
        };

        input.addEventListener('input', updateCounter);

        updateCounter();
    });
}


/* =====================================================
   BOOTSTRAP NAVIGATION
===================================================== */

function initializeNavigation() {

    document.querySelectorAll('.navbar-nav .nav-link').forEach(link => {

        link.addEventListener('click', function () {

            const navbar = document.querySelector('.navbar-collapse');

            if (
                navbar &&
                navbar.classList.contains('show') &&
                window.bootstrap
            ) {

                const collapse = bootstrap.Collapse.getInstance(navbar);

                if (collapse) {
                    collapse.hide();
                }
            }
        });
    });
}


/* =====================================================
   INITIALIZE APPLICATION
===================================================== */

document.addEventListener('DOMContentLoaded', function () {

    // Initialize the selected theme.
    const currentPreference = document.documentElement.getAttribute(
        'data-theme-preference'
    ) || document.documentElement.getAttribute('data-theme') || 'light';

    applyTheme(currentPreference);

    // Listen for operating system theme changes.
    initializeSystemTheme();

    // Initialize character counters.
    initializeCharacterCounters();

    // Initialize navigation.
    initializeNavigation();

    console.log('MOODIFY JavaScript initialized successfully.');
});
