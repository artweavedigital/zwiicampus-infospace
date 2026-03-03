// Confirmation archivage
$('.infospaceConfigArchive').on('click', function(e) {
    e.preventDefault();
    var url = $(this).attr('href');
    core.confirm(
        '<?php echo addslashes(helper::translate('Archiver cette information ?')); ?>',
        function() { window.location.href = url; }
    );
    return false;
});
// Confirmation reset lectures
$('.infospaceConfigResetread').on('click', function(e) {
    e.preventDefault();
    var url = $(this).attr('href');
    core.confirm(
        '<?php echo addslashes(helper::translate('Réinitialiser les lectures ?')); ?>',
        function() { window.location.href = url; }
    );
    return false;
});