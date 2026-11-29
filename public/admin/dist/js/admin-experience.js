document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.sidebar-group__toggle').forEach(function (button) {
        button.addEventListener('click', function () {
            var opening = button.getAttribute('aria-expanded') !== 'true';
            document.querySelectorAll('.sidebar-group').forEach(function (group) {
                var active = group === button.closest('.sidebar-group') && opening;
                group.classList.toggle('is-open', active);
                group.querySelector('button').setAttribute('aria-expanded', String(active));
                group.querySelector('.sidebar-group__panel').inert = !active;
            });
        });
    });
});
