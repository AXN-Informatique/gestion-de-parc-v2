/**
 * Fonction globale pour remplacer la fonction jQuery
 *
 *  $(function() {
 *      // ...
 *  });
 *
 *  Elle est utilisée en particulier pour la stack Blade "onload".
 *  Mais peut évidement être utilisée dans d'autres contextes.
 */
window.documentReady = function (fn) {
    if (document.readyState !== 'loading') {
        fn();
    } else {
        document.addEventListener('DOMContentLoaded', fn);
    }
}

/*!
 * Start Bootstrap - SB Admin (https://startbootstrap.com/template/sb-admin)
 * Copyright 2013-2023 Start Bootstrap
 * Licensed under MIT (https://github.com/StartBootstrap/startbootstrap-sb-admin/blob/master/LICENSE)
 */
window.addEventListener('DOMContentLoaded', event => {

    // Toggle the side navigation
    const sidebarToggle = document.body.querySelector('#sidebarToggle');
    if (sidebarToggle) {
        // Uncomment Below to persist sidebar toggle between refreshes
        // if (localStorage.getItem('sb|sidebar-toggle') === 'true') {
        //     document.body.classList.toggle('sb-sidenav-toggled');
        // }
        sidebarToggle.addEventListener('click', event => {
            event.preventDefault();
            document.body.classList.toggle('sb-sidenav-toggled');
            localStorage.setItem('sb|sidebar-toggle', document.body.classList.contains('sb-sidenav-toggled'));
        });
    }

});

import CardCollapse from "./card-collapse";
window.CardCollapse = new CardCollapse;
window.addEventListener('DOMContentLoaded', event => {
    window.CardCollapse.init()
});
