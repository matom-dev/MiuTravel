(function () {
    var profile = document.querySelector('[data-agency-profile]');
    if (!profile) return;
    var input = profile.querySelector('input[name="logo"]');
    var error = profile.querySelector('[data-profile-logo-error]');
    var originalUrl = profile.dataset.logoUrl || '';
    var previewUrl;
    function showPreview(url) {
        profile.querySelectorAll('[data-profile-logo]').forEach(function (image) {
            image.hidden = !url;
            if (url) image.src = url;
            else image.removeAttribute('src');
        });
        profile.querySelectorAll('[data-profile-logo-fallback]').forEach(function (icon) { icon.hidden = !!url; });
    }
    input.addEventListener('change', function () {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        var file = input.files[0];
        var message = file && !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)
            ? 'Vui lòng chọn ảnh JPG, PNG hoặc WebP.'
            : file && file.size > 5 * 1024 * 1024 ? 'Logo không được vượt quá 5 MB.' : '';
        input.setCustomValidity(message);
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
        error.textContent = message;
        error.hidden = !message;
        if (message || !file) { showPreview(originalUrl); return; }
        previewUrl = URL.createObjectURL(file);
        showPreview(previewUrl);
    });
    window.addEventListener('beforeunload', function () {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
    });
})();
