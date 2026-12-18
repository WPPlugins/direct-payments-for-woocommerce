(function () {
    'use strict';

    function formatBytes(bytes) {
        if (!bytes) { return '0 KB'; }
        if (bytes < 1024 * 1024) { return Math.max(1, Math.round(bytes / 1024)) + ' KB'; }
        return (bytes / (1024 * 1024)).toFixed(bytes < 10 * 1024 * 1024 ? 1 : 0) + ' MB';
    }

    function setProgress(control, percent) {
        var progress = control.querySelector('[data-file-progress]');
        var bar = control.querySelector('[data-file-progress-bar]');
        if (!progress || !bar) { return; }
        progress.hidden = false;
        bar.style.width = Math.max(0, Math.min(100, percent || 0)) + '%';
    }

    function setUploading(control, uploading) {
        control.classList.toggle('is-uploading', uploading);
        var progress = control.querySelector('[data-file-progress]');
        var size = control.querySelector('[data-file-size]');
        if (progress) { progress.hidden = !uploading; }
        if (size) { size.hidden = uploading; }
    }

    function clearPreview(control) {
        var input = control.querySelector('input[type="file"]');
        var selected = control.querySelector('[data-file-selected]');
        var preview = control.querySelector('[data-file-preview]');
        var fallback = control.querySelector('[data-file-fallback]');
        var error = control.querySelector('[data-file-error]');
        if (control._digagesRequest && control._digagesRequest.abort) { control._digagesRequest.abort(); }
        control._digagesRequest = null;
        if (input) { input.value = ''; }
        if (preview && preview.dataset.objectUrl) {
            URL.revokeObjectURL(preview.dataset.objectUrl);
            delete preview.dataset.objectUrl;
        }
        if (preview) { preview.hidden = true; preview.removeAttribute('src'); }
        if (fallback) { fallback.hidden = false; }
        if (selected) { selected.hidden = true; }
        if (error) { error.hidden = true; error.textContent = ''; }
        setUploading(control, false);
        control.dispatchEvent(new CustomEvent('digages:file-cleared', { bubbles: true }));
    }

    function showError(control, message) {
        var error = control.querySelector('[data-file-error]');
        if (error) { error.textContent = message; error.hidden = false; }
        control.classList.remove('is-uploading');
    }

    function prepareFile(input) {
        var control = input.closest('[data-digages-file-upload]');
        var file = input.files && input.files[0];
        if (!control || !file) { return; }
        var maxBytes = parseInt(control.getAttribute('data-max-bytes'), 10) || 0;
        if (maxBytes && file.size > maxBytes) {
            clearPreview(control);
            showError(control, 'This file is too large. Maximum size is ' + formatBytes(maxBytes) + '.');
            return;
        }

        var selected = control.querySelector('[data-file-selected]');
        var name = control.querySelector('[data-file-name]');
        var size = control.querySelector('[data-file-size]');
        var preview = control.querySelector('[data-file-preview]');
        var fallback = control.querySelector('[data-file-fallback]');
        var error = control.querySelector('[data-file-error]');
        if (name) { name.textContent = file.name; name.title = file.name; }
        if (size) { size.textContent = formatBytes(file.size); size.hidden = true; }
        if (error) { error.hidden = true; error.textContent = ''; }
        if (selected) { selected.hidden = false; }

        if (preview && /^image\//.test(file.type)) {
            if (preview.dataset.objectUrl) { URL.revokeObjectURL(preview.dataset.objectUrl); }
            var objectUrl = URL.createObjectURL(file);
            preview.src = objectUrl;
            preview.dataset.objectUrl = objectUrl;
            preview.hidden = false;
            if (fallback) { fallback.hidden = true; }
        } else {
            if (preview) { preview.hidden = true; }
            if (fallback) { fallback.textContent = 'PDF'; fallback.hidden = false; }
        }

        setUploading(control, true);
        setProgress(control, 12);
        window.requestAnimationFrame(function () { setProgress(control, 72); });
        window.setTimeout(function () {
            if (!input.files || input.files[0] !== file || control._digagesRequest) { return; }
            setProgress(control, 100);
            window.setTimeout(function () { setUploading(control, false); }, 180);
        }, 340);
        control.dispatchEvent(new CustomEvent('digages:file-selected', { bubbles: true, detail: { file: file } }));
    }

    document.addEventListener('change', function (event) {
        if (event.target.matches('[data-digages-file-upload] input[type="file"]')) { prepareFile(event.target); }
    });
    document.addEventListener('click', function (event) {
        var remove = event.target.closest('[data-file-remove]');
        if (remove) { event.preventDefault(); clearPreview(remove.closest('[data-digages-file-upload]')); }
    });
    document.addEventListener('dragover', function (event) {
        var chooser = event.target.closest('.digages-file-upload__chooser');
        if (!chooser) { return; }
        event.preventDefault();
        chooser.closest('[data-digages-file-upload]').classList.add('is-dragging');
    });
    document.addEventListener('dragleave', function (event) {
        var chooser = event.target.closest('.digages-file-upload__chooser');
        if (chooser) { chooser.closest('[data-digages-file-upload]').classList.remove('is-dragging'); }
    });
    document.addEventListener('drop', function (event) {
        var chooser = event.target.closest('.digages-file-upload__chooser');
        if (!chooser) { return; }
        event.preventDefault();
        var control = chooser.closest('[data-digages-file-upload]');
        var input = control.querySelector('input[type="file"]');
        control.classList.remove('is-dragging');
        if (input && event.dataTransfer && event.dataTransfer.files.length) {
            try {
                input.files = event.dataTransfer.files;
                prepareFile(input);
            } catch (ignore) {
                input.click();
            }
        }
    });

    window.DigagesFileUpload = {
        begin: function (control) { if (control) { setUploading(control, true); setProgress(control, 3); } },
        progress: function (control, percent) { if (control) { setProgress(control, percent); } },
        finish: function (control) { if (control) { setProgress(control, 100); window.setTimeout(function () { setUploading(control, false); }, 180); } },
        error: showError
    };
}());
