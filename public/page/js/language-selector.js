(function () {
    'use strict';

    var dialog = document.getElementById('language-dialog');
    var trigger = document.querySelector('[data-language-open]');
    if (!dialog || !trigger) return;

    var form = dialog.querySelector('form');
    var submitting = false;

    trigger.addEventListener('click', function () {
        if (dialog.open) return;
        dialog.showModal();
        document.documentElement.classList.add('language-dialog-open');
        trigger.setAttribute('aria-expanded', 'true');
    });

    dialog.querySelector('[data-language-close]').addEventListener('click', function () {
        dialog.close();
    });

    dialog.addEventListener('click', function (event) {
        var bounds = dialog.getBoundingClientRect();
        if (event.target === dialog && (event.clientX < bounds.left || event.clientX > bounds.right ||
            event.clientY < bounds.top || event.clientY > bounds.bottom)) {
            dialog.close();
        }
    });

    dialog.addEventListener('close', function () {
        document.documentElement.classList.remove('language-dialog-open');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.focus();
    });

    form.addEventListener('submit', function (event) {
        if (submitting) {
            event.preventDefault();
            return;
        }
        // Preserve the current section as well as the path and query string.
        form.elements.return_to.value = window.location.pathname + window.location.search + window.location.hash;
        submitting = true;
        form.setAttribute('aria-busy', 'true');
    });

    window.addEventListener('pageshow', function () {
        submitting = false;
        form.removeAttribute('aria-busy');
    });
}());
