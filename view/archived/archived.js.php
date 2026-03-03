$('.infospaceArchivedDelete').on('click', function(e) {
    e.preventDefault();
    var url = $(this).attr('href');
    core.confirm(
        '<?php echo addslashes(helper::translate('Supprimer définitivement ?')); ?>',
        function() { window.location.href = url; }
    );
    return false;
});