<?php
$userId   = infospace::$viewerId ?: $this->getUser('id');
$pageId   = $this->getUrl(0);
$baseUrl  = helper::baseUrl();
?>
<?php if (empty(infospace::$posts)): ?>
    <?php echo template::speech(helper::translate('Aucune information pour le moment.')); ?>
<?php else: ?>
<div class="infospaceHeader">
    <div class="infospaceHeaderTitle"><?php echo helper::translate('Informations'); ?></div>
    <?php if ((int)infospace::$unreadCount > 0 && $userId): ?>
        <div class="infospaceHeaderBadge" title="<?php echo helper::translate('Messages non lus'); ?>">
            <?php echo (int)infospace::$unreadCount; ?> <?php echo helper::translate('non lu(s)'); ?>
        </div>
    <?php endif; ?>
</div>
<div class="infospaceList" id="infospaceList">
<?php foreach (infospace::$posts as $pid => $post):
    $priority   = (int)($post['priority'] ?? infospace::PRIORITY_NORMAL);
    $isUnread   = $userId && !isset($post['readBy'][$userId]);
    $isAckReq   = !empty($post['ackRequired']);
    $isAcked    = $userId && isset($post['ackBy'][$userId]);
    $attachment = $post['attachment'] ?? '';

    $attachmentUrl = $attachment;
    if (!empty($attachmentUrl) && !preg_match('~^https?://~i', $attachmentUrl)) {
        $local = ltrim($attachmentUrl, '/');
        // Cas fréquent : le filemanager renvoie parfois uniquement le nom du fichier (racine = /site/file/source/)
        if (strpos($local, '/') === false && file_exists('site/file/source/' . $local)) {
            $local = 'site/file/source/' . $local;
        }
        // Compat : certains chemins anciens enregistrent "file/..." alors que les fichiers sont sous "site/file/..."
        if (strpos($local, 'file/') === 0 && file_exists('site/' . $local)) {
            $local = 'site/' . $local;
        }
        $attachmentUrl = helper::baseUrl(false) . $local;
    }
    $expOn      = (int)($post['expiresOn'] ?? 0);

    $itemClass  = 'infospaceItem';
    if ($priority === infospace::PRIORITY_URGENT)        $itemClass .= ' infospaceUrgent';
    elseif ($priority === infospace::PRIORITY_IMPORTANT) $itemClass .= ' infospaceImportant';
    if ($isUnread)                                       $itemClass .= ' infospaceUnread';
?>
    <div class="<?php echo $itemClass; ?>" data-infospace-item>
        <div class="infospaceItemMeta">
            <?php if ($priority === infospace::PRIORITY_URGENT): ?>
                <span class="infospaceTag infospaceTagUrgent"><?php echo helper::translate('URGENT'); ?></span>
            <?php elseif ($priority === infospace::PRIORITY_IMPORTANT): ?>
                <span class="infospaceTag infospaceTagImportant"><?php echo infospace::$priorities[$priority]; ?></span>
            <?php endif; ?>
            <?php if ($isUnread): ?>
                <span class="infospaceTag infospaceTagNew"><?php echo helper::translate('Nouveau'); ?></span>
            <?php endif; ?>
            <?php if ($isAckReq && $isAcked): ?>
                <span class="infospaceTag infospaceTagAcked" title="<?php echo helper::translate('Prise de connaissance enregistrée le'); ?> <?php echo helper::dateUTF8('%d/%m/%Y', $post['ackBy'][$userId]); ?>">✓ <?php echo helper::translate('Prise de connaissance enregistrée le'); ?> <?php echo helper::dateUTF8('%d/%m/%Y', $post['ackBy'][$userId]); ?></span>
            <?php endif; ?>
            <span class="infospaceDate">
                <?php echo helper::translate('Publié le'); ?> <?php echo helper::dateUTF8('%d %B %Y', $post['publishedOn'] ?? 0); ?>
                <?php if (!empty($post['modifiedOn']) && $post['modifiedOn'] > ($post['publishedOn'] ?? 0)): ?>
                    &mdash; <?php echo helper::translate('Modifié le'); ?> <?php echo helper::dateUTF8('%d %B %Y', $post['modifiedOn']); ?>
                <?php endif; ?>
                <?php if ($expOn > 0): ?>
                    &mdash; <em><?php echo helper::translate('Expire le'); ?> <?php echo helper::dateUTF8('%d/%m/%Y', $expOn); ?></em>
                <?php endif; ?>
            </span>
        </div>
        <h2 class="infospaceTitle"><?php echo htmlspecialchars($post['title'] ?? ''); ?></h2>
        <div class="infospaceContent">
            <?php echo $post['content']; ?>
        </div>
        <?php if (!empty($attachment)): ?>
        <div class="infospaceAttachment">
            <a href="<?php echo htmlspecialchars($attachmentUrl); ?>" target="_blank" rel="noopener">
                <?php echo template::ico('download'); ?>
                <?php echo helper::translate('Pièce jointe'); ?>
            </a>
        </div>
        <?php endif; ?>
        <?php if ($isAckReq && $userId && !$isAcked): ?>
        <div class="infospaceAck">
            <a class="button buttonGreen" href="<?php echo $baseUrl . $pageId . '/ack/' . $pid; ?>">
                <?php echo template::ico('check'); ?>
                <?php echo helper::translate("J'ai pris connaissance"); ?>
            </a>
        </div>
        <?php elseif ($isAckReq && !$userId): ?>
        <div class="infospaceAck">
            <a class="button buttonGrey" href="<?php echo helper::baseUrl() . 'user/login'; ?>">
                <?php echo template::ico('login'); ?>
                <?php echo helper::translate('Se connecter pour accuser réception'); ?>
            </a>
        </div>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
</div>
<div id="infospaceShowMore" style="text-align:center;margin-top:1rem;display:none">
    <button class="button" id="infospaceShowMoreBtn"><?php echo helper::translate('Voir plus'); ?></button>
</div>
<?php endif; ?>