// The class list's own script. The page works without it: every grade is a plain text field
// in a form that submits normally, and the search box stays hidden. This only adds comfort.

const gradeFields = () =>
    Array.from(document.querySelectorAll('.grade-input')).filter((field) => !field.closest('[data-student]').hidden);

function moveFrom(field, step) {
    const fields = gradeFields();
    const next = fields[fields.indexOf(field) + step];
    if (next) {
        next.focus();
    }
}

// "1.5" typed over a saved "1.50" is not a change, so compare numbers when both sides have one.
function differsFromOriginal(cell, field) {
    const original = cell.dataset.original.trim();
    const typed = field.value.trim();
    if (original === '' || typed === '') {
        return typed !== original;
    }
    return Number(typed) !== Number(original);
}

// Save grades stays disabled until a grade differs from its saved value. After a rejected save
// or the confirmation (the form carries data-has-old-input) it starts enabled, because the
// typed grades are still waiting to be saved. Without this script the button is always enabled.
const saveButton = document.querySelector('[data-save-grades]');
const gradesForm = document.querySelector('#grades-form');

function updateSaveButton() {
    if (!saveButton) {
        return;
    }
    const anyEdited = Array.from(document.querySelectorAll('.grade-cell')).some((cell) =>
        differsFromOriginal(cell, cell.querySelector('.grade-input')));
    saveButton.disabled = !anyEdited;
}

if (saveButton && gradesForm) {
    saveButton.disabled = !gradesForm.hasAttribute('data-has-old-input');
}

document.addEventListener('keydown', (event) => {
    const field = event.target;
    if (!field.matches('.grade-input')) {
        return;
    }
    if (event.key === 'Enter' || event.key === 'ArrowDown') {
        // Enter moves down like a spreadsheet and must never submit the form.
        event.preventDefault();
        moveFrom(field, 1);
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        moveFrom(field, -1);
    } else if (event.key === 'Escape') {
        const cell = field.closest('.grade-cell');
        field.value = cell.dataset.original;
        cell.classList.toggle('is-edited', differsFromOriginal(cell, field));
        updateSaveButton();
    }
});

document.addEventListener('input', (event) => {
    const field = event.target;
    if (field.matches('.grade-input')) {
        const cell = field.closest('.grade-cell');
        cell.classList.toggle('is-edited', differsFromOriginal(cell, field));
        updateSaveButton();
    }
});

// A grade is replaced by typing, so landing on it selects the whole value.
document.addEventListener('focusin', (event) => {
    if (event.target.matches('.grade-input')) {
        event.target.select();
    }
});

// Search: hide the rows that don't match, without reloading, so typed grades stay.
const filterBox = document.querySelector('[data-student-filter-box]');
if (filterBox) {
    filterBox.hidden = false;
    const noMatch = document.querySelector('[data-no-match]');
    const rows = document.querySelectorAll('[data-student]');

    filterBox.querySelector('input').addEventListener('input', (event) => {
        const term = event.target.value.trim().toLowerCase();
        let shown = 0;
        rows.forEach((row) => {
            row.hidden = !row.dataset.search.includes(term);
            shown += row.hidden ? 0 : 1;
        });
        noMatch.hidden = shown > 0;
    });
}

// After a rejected save, go to the first wrong grade.
document.querySelector('.grade-cell.is-invalid .grade-input')?.focus();
