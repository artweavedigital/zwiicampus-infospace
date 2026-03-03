$('#infospaceEditDraft').on('click', function() {
    if (typeof tinymce !== 'undefined') { tinymce.triggerSave(); }
    $('#infospaceEditState').val(0);
    $('#infospaceEditForm').trigger('submit');
});