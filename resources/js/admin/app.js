
require('./init');

import * as BackToTop from '@axn/backtotop';

(function($) {

    // Default tooltips (BS5)
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(el) {
        new bootstrap.Tooltip(el);
    });

    // Default popovers (BS5)
    document.querySelectorAll('[data-bs-toggle="popover"]').forEach(function(el) {
        new bootstrap.Popover(el);
    });

    // Back to top
    const btnBackToTop = document.getElementById('btn-back-to-top');
    if (btnBackToTop) {
        const btnBackToTopTooltip = window.bootstrap.Tooltip.getOrCreateInstance(btnBackToTop)

        btnBackToTop.addEventListener('transitionend', () => {
            btnBackToTopTooltip.hide()
        })

        BackToTop.applyToElement(btnBackToTop)
    }

    // Les listes déroulantes passent par Virtual Select (setup/virtual-select.js) ;
    // select2 ne sert plus qu'à la recherche d'adresse BAN (address/autocompletion.js).
})(jQuery);
