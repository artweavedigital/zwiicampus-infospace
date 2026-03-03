<?php
$post   = infospace::$post   ?? [];
$postId = infospace::$postId ?? '';
?>
<?php echo template::formOpen('infospaceEditForm'); ?>
<div class="row">
    <div class="col1">
        <?php echo template::button('infospaceEditBack', [
            'class' => 'buttonGrey',
            'href'  => helper::baseUrl() . $this->getUrl(0) . '/config',
            'value' => template::ico('left'),
        ]); ?>
    </div>
    <div class="col2 offset7">
        <?php echo template::button('infospaceEditDraft', [
            'uniqueSubmission' => true,
            'value' => helper::translate('Brouillon'),
        ]); ?>
        <?php echo template::hidden('infospaceEditState', ['value' => 1]); ?>
    </div>
    <div class="col2">
        <?php echo template::submit('infospaceEditSubmit', [
            'uniqueSubmission' => true,
            'value' => helper::translate('Publier'),
        ]); ?>
    </div>
</div>
<div class="row">
    <div class="col12">
        <div class="block">
            <h4><?php echo helper::translate("Modifier l'information"); ?></h4>
            <div class="row">
                <div class="col8">
                    <?php echo template::text('infospaceEditTitle', [
                        'label'    => helper::translate('Titre'),
                        'required' => true,
                        'value'    => htmlspecialchars($post['title'] ?? ''),
                    ]); ?>
                </div>
                <div class="col4">
                    <?php echo template::select('infospaceEditPriority', infospace::$priorities, [
                        'label'    => helper::translate('Priorité'),
                        'selected' => (int)($post['priority'] ?? infospace::PRIORITY_NORMAL),
                    ]); ?>
                </div>
            </div>
            <div class="row">
                <div class="col4">
                    <?php echo template::select('infospaceEditTargetRole', infospace::$targets, [
                        'label'    => helper::translate('Public cible'),
                        'selected' => (int)($post['targetRole'] ?? 0),
                    ]); ?>
                </div>
                <div class="col4">
                    <?php echo template::date('infospaceEditExpires', [
                        'label' => helper::translate('Expiration'),
                        'type'  => 'datetime-local',
                        'value' => !empty($post['expiresOn']) ? (int)$post['expiresOn'] : '',
                        'help'  => 'Laisser vide pour ne jamais expirer',
                    ]); ?>
                </div>
                <div class="col4" style="padding-top:1.4rem">
					<?php echo template::checkbox('infospaceEditAckRequired', true, helper::translate('Accusé de réception requis'), [
						'checked' => !empty($post['ackRequired'])
					]); ?>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col12">
        <div class="block">
            <?php echo template::file('infospaceEditAttachment', [
                'label' => helper::translate('Pièce jointe'),
                'type'  => 2,
                'value' => $post['attachment'] ?? '',
            ]); ?>
        </div>
    </div>
</div>
<div class="row">
    <div class="col12">
        <?php echo template::textarea('infospaceEditContent', [
            'class' => 'editorWysiwyg',
            'value' => $post['content'] ?? '',
        ]); ?>
    </div>
</div>
<?php echo template::formClose(); ?>