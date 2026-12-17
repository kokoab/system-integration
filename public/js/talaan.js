// The only script: small helpers for the shared components. Pages work without it.

// Success messages leave by themselves after five seconds.
document.querySelectorAll('[data-flash]').forEach((message) => {
    setTimeout(() => message.remove(), 5000);
});

// A dialog with a validation error opens again when the page reloads.
document.querySelectorAll('[data-open-on-load]').forEach((dialog) => {
    bootstrap.Modal.getOrCreateInstance(dialog).show();
});

// Password fields: the eye button shows or hides what was typed.
document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const field = document.getElementById(button.dataset.passwordToggle);
    button.hidden = false;
    button.addEventListener('click', () => {
        const showing = field.type === 'text';
        field.type = showing ? 'password' : 'text';
        button.setAttribute('aria-pressed', String(!showing));
        button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    });
});

// An element with data-mirror shows what is typed in that field, for example the student's
// name in Playwrite above the Register card. Its own text stays when the field is empty.
document.querySelectorAll('[data-mirror]').forEach((element) => {
    const field = document.getElementById(element.dataset.mirror);
    const emptyText = element.textContent;
    const show = () => { element.textContent = field.value.trim() || emptyText; };
    field.addEventListener('input', show);
    show();
});

// A search in filter mode hides rows that don't match, without reloading the page.
document.querySelectorAll('[data-filter]').forEach((box) => {
    const rows = document.querySelectorAll('[data-search]');
    const noMatch = document.querySelector('[data-no-match]');
    box.hidden = false;
    box.querySelector('input').addEventListener('input', (event) => {
        const term = event.target.value.trim().toLowerCase();
        let shown = 0;
        rows.forEach((row) => {
            row.hidden = !row.dataset.search.toLowerCase().includes(term);
            shown += row.hidden ? 0 : 1;
        });
        if (noMatch) {
            noMatch.hidden = shown > 0;
        }
    });
});

// A dialog puts the cursor in its first field, so typing starts at once.
document.querySelectorAll('.modal').forEach((dialog) => {
    dialog.addEventListener('shown.bs.modal', () => {
        dialog.querySelector('.modal-body input:not([type=hidden]), .modal-body select, .modal-body textarea')?.focus();
    });
});

// Widening the window past 992 px turns the menu back into the sidebar, so close the open menu
// (otherwise its dimming layer stays over the page).
const desktop = window.matchMedia('(min-width: 992px)');
desktop.addEventListener('change', (event) => {
    const sidebar = document.getElementById('sidebar');
    if (event.matches && sidebar) {
        bootstrap.Offcanvas.getInstance(sidebar)?.hide();
    }
});

// A sticky header covers the top of the page, so scrolling to a focused field keeps it below
// the header (its height changes with the screen width, so measure it).
const stickyHeader = document.querySelector('.page-header-sticky');
if (stickyHeader) {
    const keepClear = () => {
        document.documentElement.style.scrollPaddingTop = `${stickyHeader.offsetHeight + 16}px`;
    };
    keepClear();
    window.addEventListener('resize', keepClear);
}
