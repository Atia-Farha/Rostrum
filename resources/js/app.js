import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Keyboard shortcuts.
 *
 * A shortcut is declared in the markup with `data-nav-shortcut="<key>"` on
 * the element that should be activated. Keeping the mapping in the markup
 * means the badge beside a shortcut and the shortcut itself can never
 * disagree — there is one source of truth.
 *
 * Shortcuts stay out of the way while the user is typing. Anything inside
 * a text field, a select, or a contenteditable region is left alone, and
 * a modifier key means the keystroke belongs to the browser or the OS.
 */
document.addEventListener('keydown', (event) => {
    // A modified keystroke (Cmd/Ctrl/Alt) is never ours to claim.
    if (event.metaKey || event.ctrlKey || event.altKey) return;

    const target = event.target;

    // While the user is typing, every keystroke belongs to the field.
    if (target instanceof HTMLElement) {
        const tag = target.tagName;
        const isEditable =
            tag === 'INPUT' ||
            tag === 'TEXTAREA' ||
            tag === 'SELECT' ||
            target.isContentEditable;

        if (isEditable) return;
    }

    const key = event.key.toLowerCase();

    const shortcut = document.querySelector(`[data-nav-shortcut="${CSS.escape(key)}"]`);

    if (!shortcut) return;

    event.preventDefault();
    shortcut.click();
});

/**
 * Localize server-rendered UTC <time data-local-datetime> elements into the
 * visitor's browser timezone so users worldwide see their own local date/time.
 */
function formatLocalDateTimes() {
    const dateFormatter = new Intl.DateTimeFormat('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
    const timeFormatter = new Intl.DateTimeFormat('en-GB', {
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    });

    document.querySelectorAll('time[data-local-datetime]').forEach((el) => {
        const iso = el.getAttribute('datetime');
        if (!iso) return;

        const date = new Date(iso);
        if (Number.isNaN(date.getTime())) return;

        const dateEl = el.querySelector('[data-local-date]');
        const timeEl = el.querySelector('[data-local-time]');

        if (dateEl) dateEl.textContent = dateFormatter.format(date);
        if (timeEl) timeEl.textContent = timeFormatter.format(date);
        if (!dateEl && !timeEl) el.textContent = dateFormatter.format(date);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', formatLocalDateTimes);
} else {
    formatLocalDateTimes();
}

/**
 * Alpine is started last, so every scope a page can ask for — the
 * password policy above, and the toast and confirmation helpers in
 * layouts/app.blade.php — is already defined by the time the markup is
 * walked.
 */
Alpine.start();
