(function () {
    'use strict';

    const form = document.querySelector('[data-promotion-target-form]');
    if (!form) return;

    const input = form.querySelector('input[name="image"][type="file"]');
    const config = form.querySelector('[data-image-config]');
    const error = form.querySelector('[data-image-validation]');
    if (!input || !config) return;

    const orientation = config.getAttribute('data-orientation') === 'landscape' ? 'landscape' : 'portrait';
    const orientationError = config.getAttribute('data-error') || '';
    const invalidError = config.getAttribute('data-invalid') || 'Please choose a valid image.';
    const checkingMessage = config.getAttribute('data-checking') || 'Checking the image...';
    const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    let selection = 0;
    let pending = false;
    let invalid = false;
    let failureMessage = '';

    function showMessage(message) {
        if (error) {
            error.textContent = message;
            error.hidden = message === '';
        }
        if (typeof input.setCustomValidity === 'function') {
            input.setCustomValidity(message);
        }
        input.setAttribute('aria-invalid', message === '' ? 'false' : 'true');
    }

    function finish(message, isInvalid) {
        pending = false;
        invalid = isInvalid;
        failureMessage = message;
        showMessage(message);
    }

    function hasRequiredOrientation(width, height) {
        if (!width || !height) return false;
        return orientation === 'portrait' ? height > width : width > height;
    }

    function check(file) {
        const currentSelection = ++selection;
        failureMessage = '';
        if (!file) {
            pending = false;
            invalid = false;
            showMessage('');
            return;
        }

        pending = true;
        invalid = false;
        showMessage(checkingMessage);

        const extension = String(file.name || '').split('.').pop().toLowerCase();
        if (file.name && allowedExtensions.indexOf(extension) === -1) {
            finish(invalidError, true);
            return;
        }

        // The server remains the final authority in older browsers that cannot
        // inspect a local image before the form is submitted.
        if (typeof FileReader === 'undefined' || typeof Image === 'undefined') {
            pending = false;
            showMessage('');
            return;
        }

        const reader = new FileReader();
        const image = new Image();

        reader.onload = function () {
            if (currentSelection === selection) image.src = reader.result;
        };
        reader.onerror = function () {
            if (currentSelection === selection) finish(invalidError, true);
        };
        image.onload = function () {
            if (currentSelection !== selection) return;
            const valid = hasRequiredOrientation(image.naturalWidth || image.width, image.naturalHeight || image.height);
            finish(valid ? '' : orientationError, !valid);
        };
        image.onerror = function () {
            if (currentSelection === selection) finish(invalidError, true);
        };

        reader.readAsDataURL(file);
    }

    input.addEventListener('change', function () {
        check(input.files && input.files.length ? input.files[0] : null);
    });

    form.addEventListener('submit', function (event) {
        if (!pending && !invalid) return;
        event.preventDefault();
        if (pending) {
            showMessage(checkingMessage);
        } else {
            showMessage(failureMessage || orientationError);
            input.focus();
        }
    });
})();
