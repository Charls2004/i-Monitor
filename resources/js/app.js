import './bootstrap';
import { Html5Qrcode } from 'html5-qrcode';

window.Html5Qrcode = Html5Qrcode;

const uppercaseNameSelector = '[data-uppercase-name]';
const composingNameFields = new WeakSet();

function uppercaseNameValue(field, collapseSpaces = false) {
    const originalValue = field.value;
    const selectionStart = field.selectionStart;
    const selectionEnd = field.selectionEnd;
    const normalizedValue = collapseSpaces
        ? originalValue.trim().replace(/\s+/gu, ' ').toLocaleUpperCase()
        : originalValue.toLocaleUpperCase();

    if (normalizedValue === originalValue) {
        return;
    }

    let nextSelectionStart = selectionStart;
    let nextSelectionEnd = selectionEnd;

    if (!collapseSpaces && selectionStart !== null && selectionEnd !== null) {
        nextSelectionStart = originalValue.slice(0, selectionStart).toLocaleUpperCase().length;
        nextSelectionEnd = originalValue.slice(0, selectionEnd).toLocaleUpperCase().length;
    }

    field.value = normalizedValue;

    if (document.activeElement === field && nextSelectionStart !== null && nextSelectionEnd !== null) {
        field.setSelectionRange(nextSelectionStart, nextSelectionEnd);
    }
}

function initializeUppercaseNameFields(root = document) {
    if (root instanceof Element && root.matches(uppercaseNameSelector)) {
        uppercaseNameValue(root);
    }

    root.querySelectorAll?.(uppercaseNameSelector).forEach((field) => uppercaseNameValue(field));
}

document.addEventListener('compositionstart', (event) => {
    if (event.target.matches?.(uppercaseNameSelector)) {
        composingNameFields.add(event.target);
    }
});

document.addEventListener('compositionend', (event) => {
    if (event.target.matches?.(uppercaseNameSelector)) {
        composingNameFields.delete(event.target);
        uppercaseNameValue(event.target);
    }
});

document.addEventListener('input', (event) => {
    if (event.target.matches?.(uppercaseNameSelector) && !composingNameFields.has(event.target)) {
        uppercaseNameValue(event.target);
    }
});

document.addEventListener('change', (event) => {
    if (event.target.matches?.(uppercaseNameSelector) && !composingNameFields.has(event.target)) {
        uppercaseNameValue(event.target);
    }
});

document.addEventListener('blur', (event) => {
    if (event.target.matches?.(uppercaseNameSelector)) {
        uppercaseNameValue(event.target, true);
    }
}, true);

document.addEventListener('DOMContentLoaded', () => {
    initializeUppercaseNameFields();

    new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node instanceof Element) {
                    initializeUppercaseNameFields(node);
                }
            });
        });
    }).observe(document.body, { childList: true, subtree: true });

    // Browser autofill can occur shortly after the initial DOM load.
    window.setTimeout(() => initializeUppercaseNameFields(), 100);
});

window.addEventListener('pageshow', () => initializeUppercaseNameFields());
