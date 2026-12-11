(function () {
    'use strict';

    document.addEventListener('submit', function (event) {
        var form = event.target.closest('form[data-mvcard-confirm]');
        if (!form) {
            return;
        }
        var text = form.getAttribute('data-mvcard-confirm') || 'Are you sure?';
        if (!window.confirm(text)) {
            event.preventDefault();
        }
    });
})();
