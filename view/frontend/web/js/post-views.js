/**
 * Counts a post view. Framework-free, so Luma and Hyvä share it, and kept in a file
 * rather than inline so it needs no Content Security Policy exception.
 */
(function () {
    'use strict';

    function count() {
        var element = document.querySelector('[data-mageos-blog-view-url]');

        if (!element) {
            return;
        }

        fetch(element.dataset.mageosBlogViewUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: new URLSearchParams({'post_id': element.dataset.postId})
        }).catch(function () {
            // A missed view is not worth an error in the visitor's console.
        });
    }

    // A page the browser only prerendered has not been viewed yet.
    if (document.prerendering) {
        document.addEventListener('prerenderingchange', count, {once: true});
    } else if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', count);
    } else {
        count();
    }
})();
