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
