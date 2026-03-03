<?php
/**
 * This file is part of Zwii.
 *
 * Module InfoSpace v2.0 — Communications officielles dans les espaces de formation.
 *
 * Nouvelles fonctionnalités :
 *   - Accusé de réception (action ack)
 *   - Date d'expiration automatique
 *   - Pièces jointes (gestionnaire de fichiers)
 *   - Archivage (actions archive / restore / archived)
 *   - Duplication (action duplicate)
 *   - Réinitialisation des lectures (action resetread)
 *   - Ciblage par rôle (ROLE_VISITOR / ROLE_MEMBER)
 *   - Notification email à la publication
 *   - Badge non-lu dans la navigation (JS)
 *   - Pagination côté client
 *
 * @license GNU General Public License v3.0 or later
 * @link    https://zwiicampus.fr/
 */

class infospace extends common
{
    const VERSION       = '2.0.3';
    const REALNAME      = 'InfoSpace';
    const DATADIRECTORY = '';

    const PRIORITY_NORMAL    = 0;
    const PRIORITY_IMPORTANT = 1;
    const PRIORITY_URGENT    = 2;

    public static $actions = [
        'index'     => self::ROLE_VISITOR,
        'badge'     => self::ROLE_VISITOR,
        'config'    => self::ROLE_EDITOR,
        'add'       => self::ROLE_EDITOR,
        'edit'      => self::ROLE_EDITOR,
        'delete'    => self::ROLE_EDITOR,
        'archive'   => self::ROLE_EDITOR,
        'restore'   => self::ROLE_EDITOR,
        'archived'  => self::ROLE_EDITOR,
        'duplicate' => self::ROLE_EDITOR,
        'resetread' => self::ROLE_EDITOR,
        'ack'       => self::ROLE_MEMBER,
    ];

    public static $posts      = [];
    public static $post       = [];
    public static $postId     = '';
    public static $priorities = [];
    public static $targets    = [];
    public static $unreadCount = 0;
    /** ID de l'utilisateur courant (résolu côté action), utilisé dans les vues. */
    public static $viewerId    = null;

    // ── Utilitaires ────────────────────────────────────────────────────────

    private function buildPriorities(): void
    {
        self::$priorities = [
            self::PRIORITY_NORMAL    => helper::translate('Normale'),
            self::PRIORITY_IMPORTANT => helper::translate('Importante'),
            self::PRIORITY_URGENT    => helper::translate('Urgente'),
        ];
    }

    private function buildTargets(): void
    {
        self::$targets = [
            self::ROLE_VISITOR => helper::translate('Tous'),
            self::ROLE_MEMBER  => helper::translate('Membres uniquement'),
        ];
    }

    private function update(): void
    {
        $versionData = $this->getData(['module', $this->getUrl(0), 'config', 'versionData']);

        // Première installation
        if ($versionData === null) {
            $this->setData(['module', $this->getUrl(0), 'config', 'versionData', self::VERSION]);
            $this->setData(['module', $this->getUrl(0), 'posts', []]);
            return;
        }

        // Migration v1.x → v2.0 : ajouter les champs manquants aux posts existants
        if (version_compare((string) $versionData, '2.0.0', '<')) {
            $posts = $this->getData(['module', $this->getUrl(0), 'posts']) ?? [];
            $defaults = [
                'archived'    => false,
                'targetRole'  => self::ROLE_VISITOR,
                'expiresOn'   => 0,
                'ackRequired' => false,
                'ackBy'       => [],
                'attachment'  => '',
            ];
            foreach ($posts as $pid => $post) {
                $patch = [];
                foreach ($defaults as $key => $default) {
                    if (!array_key_exists($key, $post)) {
                        $patch[$key] = $default;
                    }
                }
                if (!empty($patch)) {
                    foreach ($patch as $key => $value) {
                        $this->setData(['module', $this->getUrl(0), 'posts', $pid, $key, $value]);
                    }
                }
            }
            $this->setData(['module', $this->getUrl(0), 'config', 'versionData', self::VERSION]);
        }
    }

    private function sortByDate(array $posts): array
    {
        uasort($posts, fn($a, $b) => ($b['publishedOn'] ?? 0) - ($a['publishedOn'] ?? 0));
        return $posts;
    }

    /** Génère un ID unique sans dépendre d'un champ de formulaire */
    private function generatePostId(): string
    {
        $existing = array_merge(
            array_keys($this->getData(['module', $this->getUrl(0), 'posts']) ?? []),
            array_keys(self::$actions),
            array_keys($this->getData(['page']) ?? [])
        );
        do {
            $id = 'info' . substr(md5(uniqid('', true)), 0, 6);
        } while (in_array($id, $existing, true));
        return $id;
    }

    /**
     * Envoie un email à tous les utilisateurs dont le rôle est >= $minRole.
     */
    private function notifyByEmail(string $title, string $content, int $minRole): void
    {
        $siteTitle = (string) ($this->getData(['config', 'title']) ?? 'InfoSpace');
        $from      = (string) ($this->getData(['config', 'smtp', 'from']) ?? 'no-reply@localhost');
        $subject   = '[' . $siteTitle . '] ' . $title;

        $plain = trim(strip_tags($content));
        $plain = mb_substr($plain, 0, 1200);
        $link  = helper::baseUrl() . $this->getUrl(0);

        $body = '<p>Bonjour,</p>'
            . '<p>Une nouvelle information a été publiée :</p>'
            . '<p><strong>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</strong></p>'
            . '<p>' . nl2br(htmlspecialchars($plain, ENT_QUOTES, 'UTF-8')) . '</p>'
            . '<p><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '</a></p>';

        foreach (($this->getData(['user']) ?? []) as $user) {
            if (
                isset($user['mail'], $user['role']) &&
                (int) $user['role'] >= max(self::ROLE_MEMBER, $minRole) &&
                filter_var($user['mail'], FILTER_VALIDATE_EMAIL)
            ) {
                $this->sendMail($user['mail'], $subject, $body, null, $from);
            }
        }
    }

    // ── ACTION index ────────────────────────────────────────────────────────

    /**
     * Retourne l'ID de l'utilisateur connecté.
     * Fallback nécessaire pour l'admin dont getUser('id') peut retourner null
     * selon la version de ZwiiCMS.
     */
    private function resolveUserId(): ?string
    {
        $id = $this->getUser('id');
        if ($id) {
            return (string) $id;
        }
        // Fallback : parcourir les clés de session connues de ZwiiCMS
        $sessionKeys = ['ZWII_USER_ID', 'ZWII_USER', 'userId', 'user_id', 'userid'];
        foreach ($sessionKeys as $key) {
            if (!empty($_SESSION[$key])) {
                return (string) $_SESSION[$key];
            }
        }
        return null;
    }

    public function index(): void
    {
        $this->update();
        $this->buildPriorities();

        $userId   = $this->resolveUserId();
        self::$viewerId = $userId;
        $userRole = $userId ? (int)$this->getData(['user', $userId, 'role']) : self::ROLE_VISITOR;
        $now      = time();

        $allPosts = $this->getData(['module', $this->getUrl(0), 'posts']) ?? [];

        // Filtrer : publié, non archivé, non expiré, ciblage rôle
        $visible = array_filter($allPosts, function($p) use ($userRole, $now) {
            if (($p['state']    ?? false) !== true)  return false;
            if (($p['archived'] ?? false) === true)  return false;
            $exp = (int)($p['expiresOn'] ?? 0);
            if ($exp > 0 && $now > $exp)             return false;
            if ((int)($p['targetRole'] ?? 0) > $userRole) return false;
            return true;
        });

        self::$posts = $this->sortByDate($visible);

        // Compteur non-lus pour badge nav
        self::$unreadCount = 0;
        if ($userId) {
            foreach (self::$posts as $p) {
                if (!isset($p['readBy'][$userId])) {
                    self::$unreadCount++;
                }
            }
        }

        // Marquage automatique lu
        if ($userId) {
            foreach (self::$posts as $pid => $p) {
                if (!isset($p['readBy'][$userId])) {
                    $this->setData(['module', $this->getUrl(0), 'posts', $pid, 'readBy', $userId, $now]);
                }
            }
        }

        $this->addOutput([
            'showBarEditButton' => true,
            'showPageContent'   => true,
            'view'              => 'index',
        ]);
    }

    /**
     * Endpoint JSON : retourne le nombre de messages non lus pour l'utilisateur courant.
     * Usage : /<pageId>/badge
     */
    public function badge(): void
    {
        $this->update();
        $userId   = $this->resolveUserId();
        $userRole = $userId ? (int)$this->getData(['user', $userId, 'role']) : self::ROLE_VISITOR;
        $now      = time();

        $allPosts = $this->getData(['module', $this->getUrl(0), 'posts']) ?? [];
        $visible = array_filter($allPosts, function($p) use ($userRole, $now) {
            if (($p['state']    ?? false) !== true)  return false;
            if (($p['archived'] ?? false) === true)  return false;
            $exp = (int)($p['expiresOn'] ?? 0);
            if ($exp > 0 && $now > $exp)             return false;
            if ((int)($p['targetRole'] ?? 0) > $userRole) return false;
            return true;
        });

        $unread = 0;
        if ($userId) {
            foreach ($visible as $p) {
                if (!isset($p['readBy'][$userId])) {
                    $unread++;
                }
            }
        }

        $this->addOutput([
            'display' => self::DISPLAY_JSON,
            'content' => [
                'pageId' => (string)$this->getUrl(0),
                'userId' => $userId,
                'unread' => $unread,
            ]
        ]);
    }

    // ── ACTION ack — Accusé de réception ───────────────────────────────────

    public function ack(): void
    {
        $this->update();
        $postId = $this->getUrl(2);
        $userId = $this->resolveUserId();

        if (
            $userId &&
            $this->getData(['module', $this->getUrl(0), 'posts', $postId]) !== null
        ) {
            $now = time();
            $this->setData(['module', $this->getUrl(0), 'posts', $postId, 'ackBy', $userId, $now]);
            // Marquer aussi comme lu si ce n'est pas déjà fait
            if (!$this->getData(['module', $this->getUrl(0), 'posts', $postId, 'readBy', $userId])) {
                $this->setData(['module', $this->getUrl(0), 'posts', $postId, 'readBy', $userId, $now]);
            }
            $notification = helper::translate('Accusé de réception enregistré');
        } else {
            $notification = helper::translate('Information introuvable');
        }

        $this->addOutput([
            'redirect'     => helper::baseUrl() . $this->getUrl(0),
            'notification' => $notification,
            'state'        => true,
        ]);
    }

    // ── ACTION config ────────────────────────────────────────────────────────

    public function config(): void
    {
        $this->update();

        if ($this->getUser('permission', __CLASS__, __FUNCTION__) !== true) {
            $this->addOutput(['access' => false]);
            return;
        }

        $this->buildPriorities();

        $allPosts = $this->sortByDate(
            array_filter(
                $this->getData(['module', $this->getUrl(0), 'posts']) ?? [],
                fn($p) => ($p['archived'] ?? false) !== true
            )
        );

        $now = time();

        foreach ($allPosts as $pid => $post) {
            $priority   = (int)($post['priority'] ?? self::PRIORITY_NORMAL);
            $exp        = (int)($post['expiresOn'] ?? 0);
            $isExpired  = $exp > 0 && $now > $exp;
            $ackCount   = count($post['ackBy'] ?? []);
            $readCount  = count($post['readBy'] ?? []);

            $stateLabel = ($post['state'] ?? false)
                ? helper::translate('Publié')
                : helper::translate('Brouillon');
            if ($isExpired) {
                $stateLabel = helper::translate('Expiré');
            }

            $authorId = $post['userId'] ?? '';
            $author   = $authorId
                ? trim(($this->getData(['user', $authorId, 'firstname']) ?? '') . ' ' . ($this->getData(['user', $authorId, 'lastname']) ?? ''))
                : '—';

            self::$posts[] = [
                htmlspecialchars($post['title'] ?? ''),
                self::$priorities[$priority],
                $author,
                helper::dateUTF8('%d/%m/%Y', $post['publishedOn'] ?? 0),
                $stateLabel,
                $readCount . ($ackCount ? ' / ' . $ackCount . ' ✓' : ''),
                // Boutons d'action
                template::button('infospaceConfigEdit' . $pid, [
                    'href'  => helper::baseUrl() . $this->getUrl(0) . '/edit/' . $pid,
                    'value' => template::ico('pencil'),
                ]) .
                template::button('infospaceConfigDuplicate' . $pid, [
                    'class' => 'infospaceConfigDuplicate',
                    'href'  => helper::baseUrl() . $this->getUrl(0) . '/duplicate/' . $pid,
                    'value' => template::ico('clone'),
                ]) .
                template::button('infospaceConfigResetread' . $pid, [
                    'class' => 'infospaceConfigResetread buttonGrey',
                    'href'  => helper::baseUrl() . $this->getUrl(0) . '/resetread/' . $pid,
                    'value' => template::ico('eye'),
                ]) .
                template::button('infospaceConfigArchive' . $pid, [
                    'class' => 'infospaceConfigArchive buttonOrange',
                    'href'  => helper::baseUrl() . $this->getUrl(0) . '/archive/' . $pid,
                    'value' => template::ico('folder'),
                ]),
            ];
        }

        $this->addOutput([
            'title'  => helper::translate('Gestion InfoSpace'),
            'view'   => 'config',
            'vendor' => ['datatables'],
        ]);
    }

    // ── ACTION add ────────────────────────────────────────────────────────

    public function add(): void
    {
        $this->update();

        if ($this->getUser('permission', __CLASS__, __FUNCTION__) !== true) {
            $this->addOutput(['access' => false]);
            return;
        }

        if ($this->isPost()) {
            $title = $this->getInput('infospaceAddTitle', helper::FILTER_STRING_SHORT, true);
            $content = $this->getInput('infospaceAddContent', null);
            if (empty(self::$inputNotices)) {
                $postId     = $this->generatePostId();
                $state      = (bool) $this->getInput('infospaceAddState',      helper::FILTER_BOOLEAN);
                $expiresRaw = trim($this->getInput('infospaceAddExpires', helper::FILTER_STRING_SHORT) ?? '');
                $userId     = $this->resolveUserId();

                $this->setData([
                    'module', $this->getUrl(0), 'posts', $postId,
                    [
                        'title'       => $title,
                        'content'     => $content,
                        'priority'    => (int) $this->getInput('infospaceAddPriority',   helper::FILTER_INT),
                        'state'       => $state,
                        'archived'    => false,
                        'targetRole'  => (int) $this->getInput('infospaceAddTargetRole', helper::FILTER_INT),
                        'expiresOn'   => $expiresRaw !== '' ? (int)strtotime($expiresRaw) : 0,
                        'ackRequired' => (bool) $this->getInput('infospaceAddAckRequired', helper::FILTER_BOOLEAN),
                        'attachment'  => trim($this->getInput('infospaceAddAttachment', helper::FILTER_STRING_SHORT) ?? ''),
                        'publishedOn' => time(),
                        'modifiedOn'  => time(),
                        'userId'      => $userId,
                        'readBy'      => [],
                        'ackBy'       => [],
                    ]
                ]);

                // Notification email optionnelle à la publication
                if ($state && $this->getInput('infospaceAddNotify', helper::FILTER_BOOLEAN)) {
                    $targetRole = (int) $this->getInput('infospaceAddTargetRole', helper::FILTER_INT);
                    $this->notifyByEmail($title, $content, $targetRole);
                }

                $this->addOutput([
                    'redirect'     => helper::baseUrl() . $this->getUrl(0) . '/config',
                    'notification' => helper::translate('Information créée'),
                    'state'        => true,
                ]);
                return;
            }
        }

        $this->buildPriorities();
        $this->buildTargets();
        $this->addOutput([
            'title'  => helper::translate('Nouvelle information'),
            'vendor' => ['tinymce'],
            'view'   => 'add',
        ]);
    }

    // ── ACTION edit ────────────────────────────────────────────────────────

    public function edit(): void
    {
        $this->update();

        if ($this->getUser('permission', __CLASS__, __FUNCTION__) !== true) {
            $this->addOutput(['access' => false]);
            return;
        }

        self::$postId = $this->getUrl(2);

        if ($this->getData(['module', $this->getUrl(0), 'posts', self::$postId]) === null) {
            $this->addOutput([
                'redirect'     => helper::baseUrl() . $this->getUrl(0) . '/config',
                'notification' => helper::translate('Information introuvable'),
            ]);
            return;
        }

        if ($this->isPost()) {
            $title   = $this->getInput('infospaceEditTitle',   helper::FILTER_STRING_SHORT, true);
            $content = $this->getInput('infospaceEditContent', null);

            if (empty(self::$inputNotices)) {
                $state      = (bool) $this->getInput('infospaceEditState',     helper::FILTER_BOOLEAN);
                $expiresRaw = trim($this->getInput('infospaceEditExpires', helper::FILTER_STRING_SHORT) ?? '');

                $this->setData([
                    'module', $this->getUrl(0), 'posts', self::$postId,
                    [
                        'title'       => $title,
                        'content'     => $content,
                        'priority'    => (int) $this->getInput('infospaceEditPriority',    helper::FILTER_INT),
                        'state'       => $state,
                        'archived'    => false,
                        'targetRole'  => (int) $this->getInput('infospaceEditTargetRole',  helper::FILTER_INT),
                        'expiresOn'   => $expiresRaw !== '' ? (int)strtotime($expiresRaw) : 0,
                        'ackRequired' => (bool) $this->getInput('infospaceEditAckRequired', helper::FILTER_BOOLEAN),
                        'attachment'  => trim($this->getInput('infospaceEditAttachment', helper::FILTER_STRING_SHORT) ?? ''),
                        'publishedOn' => $this->getData(['module', $this->getUrl(0), 'posts', self::$postId, 'publishedOn']),
                        'modifiedOn'  => time(),
                        'userId'      => $this->getData(['module', $this->getUrl(0), 'posts', self::$postId, 'userId']),
                        'readBy'      => $this->getData(['module', $this->getUrl(0), 'posts', self::$postId, 'readBy'])  ?? [],
                        'ackBy'       => $this->getData(['module', $this->getUrl(0), 'posts', self::$postId, 'ackBy'])   ?? [],
                    ]
                ]);

                $this->addOutput([
                    'redirect'     => helper::baseUrl() . $this->getUrl(0) . '/config',
                    'notification' => helper::translate('Modifications enregistrées'),
                    'state'        => true,
                ]);
                return;
            }
        }

        self::$post = $this->getData(['module', $this->getUrl(0), 'posts', self::$postId]) ?? [];
        $this->buildPriorities();
        $this->buildTargets();

        $this->addOutput([
            'title'  => helper::translate("Modifier l'information"),
            'vendor' => ['tinymce'],
            'view'   => 'edit',
        ]);
    }

    // ── ACTION duplicate ───────────────────────────────────────────────────

    public function duplicate(): void
    {
        if ($this->getUser('permission', __CLASS__, 'add') !== true) {
            $this->addOutput(['access' => false]);
            return;
        }

        $srcId = $this->getUrl(2);
        $src   = $this->getData(['module', $this->getUrl(0), 'posts', $srcId]);

        if ($src === null) {
            $this->addOutput([
                'redirect'     => helper::baseUrl() . $this->getUrl(0) . '/config',
                'notification' => helper::translate('Information introuvable'),
            ]);
            return;
        }

        $newId = $this->generatePostId();
        $this->setData([
            'module', $this->getUrl(0), 'posts', $newId,
            array_merge($src, [
                'title'       => helper::translate('Copie de') . ' ' . ($src['title'] ?? ''),
                'state'       => false,
                'archived'    => false,
                'publishedOn' => time(),
                'modifiedOn'  => time(),
                'userId'      => $this->resolveUserId(),
                'readBy'      => [],
                'ackBy'       => [],
            ])
        ]);

        $this->addOutput([
            'redirect'     => helper::baseUrl() . $this->getUrl(0) . '/edit/' . $newId,
            'notification' => helper::translate('Information dupliquée'),
            'state'        => true,
        ]);
    }

    // ── ACTION archive ─────────────────────────────────────────────────────

    public function archive(): void
    {
        if ($this->getUser('permission', __CLASS__, 'delete') !== true) {
            $this->addOutput(['access' => false]);
            return;
        }

        $postId = $this->getUrl(2);
        if ($this->getData(['module', $this->getUrl(0), 'posts', $postId]) === null) {
            $this->addOutput(['access' => false]);
            return;
        }

        $this->setData(['module', $this->getUrl(0), 'posts', $postId, 'archived', true]);
        $this->setData(['module', $this->getUrl(0), 'posts', $postId, 'state',    false]);

        $this->addOutput([
            'redirect'     => helper::baseUrl() . $this->getUrl(0) . '/config',
            'notification' => helper::translate('Information archivée'),
            'state'        => true,
        ]);
    }

    // ── ACTION restore ─────────────────────────────────────────────────────

    public function restore(): void
    {
        if ($this->getUser('permission', __CLASS__, 'edit') !== true) {
            $this->addOutput(['access' => false]);
            return;
        }

        $postId = $this->getUrl(2);
        if ($this->getData(['module', $this->getUrl(0), 'posts', $postId]) === null) {
            $this->addOutput(['access' => false]);
            return;
        }

        $this->setData(['module', $this->getUrl(0), 'posts', $postId, 'archived', false]);

        $this->addOutput([
            'redirect'     => helper::baseUrl() . $this->getUrl(0) . '/archived',
            'notification' => helper::translate('Information restaurée'),
            'state'        => true,
        ]);
    }

    // ── ACTION archived — Vue des archives ────────────────────────────────

    public function archived(): void
    {
        $this->update();

        if ($this->getUser('permission', __CLASS__, 'config') !== true) {
            $this->addOutput(['access' => false]);
            return;
        }

        $this->buildPriorities();

        $archivedPosts = $this->sortByDate(
            array_filter(
                $this->getData(['module', $this->getUrl(0), 'posts']) ?? [],
                fn($p) => ($p['archived'] ?? false) === true
            )
        );

        foreach ($archivedPosts as $pid => $post) {
            $priority = (int)($post['priority'] ?? self::PRIORITY_NORMAL);

            $authorId = $post['userId'] ?? '';
            $author   = $authorId
                ? trim(($this->getData(['user', $authorId, 'firstname']) ?? '') . ' ' . ($this->getData(['user', $authorId, 'lastname']) ?? ''))
                : '—';

            self::$posts[] = [
                htmlspecialchars($post['title'] ?? ''),
                self::$priorities[$priority],
                $author,
                helper::dateUTF8('%d/%m/%Y', $post['publishedOn'] ?? 0),
                template::button('infospaceArchivedRestore' . $pid, [
                    'class' => 'buttonGreen',
                    'href'  => helper::baseUrl() . $this->getUrl(0) . '/restore/' . $pid,
                    'value' => template::ico('check'),
                ]) .
                template::button('infospaceArchivedDelete' . $pid, [
                    'class' => 'infospaceArchivedDelete buttonRed',
                    'href'  => helper::baseUrl() . $this->getUrl(0) . '/delete/' . $pid,
                    'value' => template::ico('cancel'),
                ]),
            ];
        }

        $this->addOutput([
            'title'  => helper::translate('Archives InfoSpace'),
            'view'   => 'archived',
            'vendor' => ['datatables'],
        ]);
    }

    // ── ACTION delete — Suppression définitive ─────────────────────────────

    public function delete(): void
    {
        if (
            $this->getUser('permission', __CLASS__, __FUNCTION__) !== true ||
            $this->getData(['module', $this->getUrl(0), 'posts', $this->getUrl(2)]) === null
        ) {
            $this->addOutput(['access' => false]);
            return;
        }

        $this->deleteData(['module', $this->getUrl(0), 'posts', $this->getUrl(2)]);

        $this->addOutput([
            'redirect'     => helper::baseUrl() . $this->getUrl(0) . '/archived',
            'notification' => helper::translate('Information supprimée'),
            'state'        => true,
        ]);
    }

    // ── ACTION resetread ───────────────────────────────────────────────────

    public function resetread(): void
    {
        if ($this->getUser('permission', __CLASS__, 'edit') !== true) {
            $this->addOutput(['access' => false]);
            return;
        }

        $postId = $this->getUrl(2);
        if ($this->getData(['module', $this->getUrl(0), 'posts', $postId]) === null) {
            $this->addOutput(['access' => false]);
            return;
        }

        $this->setData(['module', $this->getUrl(0), 'posts', $postId, 'readBy', []]);
        $this->setData(['module', $this->getUrl(0), 'posts', $postId, 'ackBy',   []]);

        $this->addOutput([
            'redirect'     => helper::baseUrl() . $this->getUrl(0) . '/config',
            'notification' => helper::translate('Lectures réinitialisées'),
            'state'        => true,
        ]);
    }
}