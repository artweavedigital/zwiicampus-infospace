<?php echo template::formOpen('infospaceAddForm'); ?>
<div class="row">
    <div class="col1">
        <?php echo template::button('infospaceAddBack', [
            'class' => 'buttonGrey',
            'href'  => helper::baseUrl() . $this->getUrl(0) . '/config',
            'value' => template::ico('left'),
        ]); ?>
    </div>
    <div class="col2 offset7">
        <?php echo template::button('infospaceAddDraft', [
            'uniqueSubmission' => true,
            'value' => helper::translate('Brouillon'),
        ]); ?>
        <?php echo template::hidden('infospaceAddState', ['value' => 1]); ?>
    </div>
    <div class="col2">
        <?php echo template::submit('infospaceAddSubmit', [
            'uniqueSubmission' => true,
            'value' => helper::translate('Publier'),
        ]); ?>
    </div>
</div>
<div class="row">
    <div class="col12">
        <div class="block">
            <h4><?php echo helper::translate('Nouvelle information'); ?></h4>
            <div class="row">
                <div class="col8">
                    <?php echo template::text('infospaceAddTitle', [
                        'label'    => helper::translate('Titre'),
                        'required' => true,
                    ]); ?>
                </div>
                <div class="col4">
                    <?php echo template::select('infospaceAddPriority', infospace::$priorities, [
                        'label' => helper::translate('Priorité'),
                    ]); ?>
                </div>
            </div>
            <div class="row">
                <div class="col4">
                    <?php echo template::select('infospaceAddTargetRole', infospace::$targets, [
                        'label' => helper::translate('Public cible'),
                    ]); ?>
                </div>
                <div class="col4">
                    <?php echo template::date('infospaceAddExpires', [
                        'label' => helper::translate('Expiration'),
                        'type'  => 'datetime-local',
                        'help'  => 'Laisser vide pour ne jamais expirer',
                    ]); ?>
                </div>
                <div class="col4" style="padding-top:1.4rem">
					<?php echo template::checkbox('infospaceAddAckRequired', true, helper::translate('Accusé de réception requis'), [
						'checked' => false
					]); ?>
					<?php echo template::checkbox('infospaceAddNotify', true, helper::translate('Notifier les membres par email'), [
						'checked' => false
					]); ?>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col12">
        <div class="block">
            <?php echo template::file('infospaceAddAttachment', [
                'label' => helper::translate('Pièce jointe'),
                'type'  => 2,
            ]); ?>
        </div>
    </div>
</div>
<div class="row">
    <div class="col12">
        <?php echo template::textarea('infospaceAddContent', [
            'class' => 'editorWysiwyg',
        ]); ?>
    </div>
</div>
<?php echo template::formClose(); ?>