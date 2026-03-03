/**
 * InfoSpace — index.js.php
 * Pagination côté client + badge non-lu dans la navigation
 */
(function() {
    var PAGE_SIZE   = 5;
    var items       = document.querySelectorAll('[data-infospace-item]');
    var showMoreDiv = document.getElementById('infospaceShowMore');
    var btn         = document.getElementById('infospaceShowMoreBtn');
    var shown       = 0;

    function showNext() {
        var limit = Math.min(shown + PAGE_SIZE, items.length);
        for (var i = shown; i < limit; i++) {
            items[i].style.display = '';
        }
        shown = limit;
        if (shown >= items.length && showMoreDiv) {
            showMoreDiv.style.display = 'none';
        }
    }

    if (items.length > PAGE_SIZE) {
        // Masquer tous les posts dès le départ
        for (var j = 0; j < items.length; j++) {
            items[j].style.display = 'none';
        }
        if (showMoreDiv) showMoreDiv.style.display = 'block';
        if (btn) btn.addEventListener('click', showNext);
        showNext();
    }

    // Badge non-lu dans la navigation
    // Note : le script du module n'est injecté que sur la page InfoSpace.
    // Pour un badge global (toutes pages), utiliser le snippet optionnel fourni dans la doc.
    var unread = <?php echo (int)infospace::$unreadCount; ?>;
    if (unread > 0) {
        var pageId = '<?php echo addslashes($this->getUrl(0)); ?>';
        var selectors = 'nav a, #menu a, #nav a, #navfixedconnected a, #navfixedlogout a';
        document.querySelectorAll(selectors).forEach(function(link) {
            if (!link || !link.href) return;
            // Éviter les doublons
            if (link.querySelector && link.querySelector('.infospaceNavBadge')) return;

            var ok = false;
            try {
                var u = new URL(link.href, window.location.href);
                var path = u.pathname || '';
                // Match segment : /pageId ou /pageId/
                ok = (path.indexOf('/' + pageId) !== -1);
            } catch (e) {
                ok = (String(link.href).indexOf(pageId) !== -1);
            }

            if (ok) {
                var badge = document.createElement('span');
                badge.className = 'infospaceNavBadge';
                badge.textContent = unread;
                link.appendChild(badge);
            }
        });
    }
})();