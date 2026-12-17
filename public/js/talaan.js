// The only script: small helpers for the shared components. Pages work without it.

// Success messages leave by themselves after five seconds.
document.querySelectorAll('[data-flash]').forEach((message) => {
    setTimeout(() => message.remove(), 5000);
});

// A dialog with a validation error opens again when the page reloads.
document.querySelectorAll('[data-open-on-load]').forEach((dialog) => {
    bootstrap.Modal.getOrCreateInstance(dialog).show();
});
