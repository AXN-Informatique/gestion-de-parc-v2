// jQuery
window.$ = window.jQuery = require('jquery');

/**
 * Bootstrap 5 : composants importés puis exposés via l'objet global `bootstrap`.
 */

import {
    Alert
 //   , Button
 //   , Carousel
    , Collapse
    , Dropdown
    , Modal
 //   , Offcanvas
    , Popover
 //   , ScrollSpy
 //   , Tab
 //   , Toast
    , Tooltip
} from 'bootstrap';

window.bootstrap = {};
window.bootstrap.Alert = Alert;
// window.bootstrap.Button = Button;
// window.bootstrap.Carousel = Carousel;
window.bootstrap.Collapse = Collapse;
window.bootstrap.Dropdown = Dropdown;
window.bootstrap.Modal = Modal;
// window.bootstrap.Offcanvas = Offcanvas;
window.bootstrap.Popover = Popover;
// window.bootstrap.ScrollSpy = ScrollSpy;
// window.bootstrap.Tab = Tab;
// window.bootstrap.Toast = Toast;
window.bootstrap.Tooltip = Tooltip;


// SB Admin
require('../../vendor/sb-admin/js/sb-admin.js');

// Axios
window.axios = require('axios');

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

let token = document.head.querySelector('meta[name="csrf-token"]');

if (token) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
} else {
    console.error('CSRF token not found: https://laravel.com/docs/csrf#csrf-x-csrf-token');
}

// Search helpers
import '../../vendor/search-helpers/js/sortable-table-columns.js';

// Tom Select : toutes les listes déroulantes du back-office
require('./setup/tom-select.js');

// Sélecteur à étiquettes ([data-tag-picker]) des blocs d'association
require('./setup/tag-picker.js');

// Afficher / masquer une valeur secrète ([data-secret-toggle])
require('./setup/secret-toggle.js');

// Bloc visible selon une case à cocher ([data-visible-si])
require('./setup/visible-si.js');

// Sortable JS
import Sortable from 'sortablejs';
window.Sortable = Sortable;

// SpeakingURL
window.getSlug = require('speakingurl');

// Autosize textarea
import autosize from 'autosize'
window.autosize = autosize;

// Languages toggler
// import languagesToggler from './../../vendor/multilingual/js/languages-toggler.js';
// window.languagesToggler = languagesToggler;

// Address autocompletion from BAN
window.addressAutoCompletion = require('./address/autocompletion.js');

// CKEditor 5 : fichiers de ./ckeditor/build/ générés par l'online builder (https://ckeditor.com/ckeditor-5/online-builder)
window.ClassicEditor = require('./ckeditor/build/ckeditor.js');
require ('./ckeditor/config.js');

// sweetalert2
import Swal from 'sweetalert2'
window.Swal = Swal;


// Accordéon de l'aperçu des demandes d'intervention ([data-accordeon-demandes])
require('./setup/accordeon-demandes.js');
