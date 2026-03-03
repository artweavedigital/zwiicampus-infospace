$('#infospaceAddDraft').on('click', function() {
    if (typeof tinymce !== 'undefined') { tinymce.triggerSave(); }
    $('#infospaceAddState').val(0);
    $('#infospaceAddForm').trigger('submit');
});