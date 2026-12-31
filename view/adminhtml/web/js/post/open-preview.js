define([], function () {
    'use strict';

    return function (config, element) {
        element.addEventListener('click', function (event) {
            event.preventDefault();
            window.open(config.url, '_blank', 'noopener');
        });
    };
});
