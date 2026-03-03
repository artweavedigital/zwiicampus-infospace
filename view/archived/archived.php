<?php
$pageId  = $this->getUrl(0);
$baseUrl = helper::baseUrl();
?>
<div class="row">
    <div class="col1">
        <?php echo template::button('infospaceArchivedBack', [
            'class' => 'buttonGrey',
            'href'  => $baseUrl . $pageId . '/config',
            'value' => template::ico('left'),
        ]); ?>
    </div>
</div>
<?php if (empty(infospace::$posts)): ?>
    <?php echo template::speech(helper::translate('Aucune archive.')); ?>
<?php else: ?>
<?php echo template::table(
    [4, 1, 1, 1, 2],
    infospace::$posts,
    [
        helper::translate('Titre'),
        helper::translate('Priorité'),
        helper::translate('Auteur'),
        helper::translate('Publié le'),
        '',
    ],
    ['id' => 'infospaceArchivedTable']
); ?>
<?php endif; ?>