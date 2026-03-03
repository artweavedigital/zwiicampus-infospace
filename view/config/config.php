<?php
$pageId  = $this->getUrl(0);
$baseUrl = helper::baseUrl();
?>
<div class="row">
    <div class="col1">
        <?php echo template::button('infospaceConfigBack', [
            'class' => 'buttonGrey',
            'href'  => $baseUrl . $pageId,
            'value' => template::ico('left'),
        ]); ?>
    </div>
    <div class="col2 offset7">
        <?php echo template::button('infospaceConfigArchived', [
            'class' => 'buttonGrey',
            'href'  => $baseUrl . $pageId . '/archived',
            'value' => helper::translate('Archives InfoSpace'),
        ]); ?>
    </div>
    <div class="col2">
        <?php echo template::button('infospaceConfigAdd', [
            'class' => 'buttonGreen',
            'href'  => $baseUrl . $pageId . '/add',
            'ico'   => 'plus',
            'value' => helper::translate('Nouvelle information'),
        ]); ?>
    </div>
</div>
<?php echo template::table(
    [3, 1, 1, 1, 1, 1, 2],
    infospace::$posts,
    [
        helper::translate('Titre'),
        helper::translate('Priorité'),
        helper::translate('Auteur'),
        helper::translate('Publié le'),
        helper::translate('Statut'),
        helper::translate('Lecture(s)'),
        '',
    ],
    ['id' => 'infospaceDataTable']
); ?>