(function ($) {
    'use strict';

    function watchDescription(editor) {
        if (!editor || editor.digagesDescriptionChangesBound) return;
        var $textarea = $(editor.getElement());
        if (!$textarea.closest('.digages-payment-description-editor').length || !$textarea.closest('#mainform').length) return;

        editor.digagesDescriptionChangesBound = true;
        editor.on('input change Undo Redo', function () {
            if (!editor.initialized || editor.isHidden()) return;
            editor.save();
            // WooCommerce enables Save Changes and its navigation warning on input.
            $textarea.trigger('input');
        });
    }

    $(document).on('tinymce-editor-init.digagesDescriptionChanges', function (event, editor) {
        watchDescription(editor);
    });

    $(function () {
        if (window.tinymce) $.each(window.tinymce.editors, function (index, editor) {
            watchDescription(editor);
        });
    });
}(jQuery));
