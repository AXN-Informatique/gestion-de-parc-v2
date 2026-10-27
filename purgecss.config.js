
// Paramètres
const purge_admin = false;
const debug = false;

// Cible (admin uniquement : plus de front public)
const target = process.env.TARGET;

// Utilisation glob
const glob = require('glob');

// Config admin
if (purge_admin && target == 'admin') {
    module.exports = {
        content: [
            './resources/js/admin/**/*.js',
            './resources/vendor/**/*.js',
            './resources/views/admin/**/*.blade.php',
            './resources/views/layouts/admin.blade.php',
            './resources/views/layouts/auth.blade.php',
            './resources/views/layouts/partials/admin/**.blade.php',
            './resources/views/layouts/partials/pagination/*.blade.php',
            './resources/views/layouts/vendor/pagination/*.blade.php',
        ],
        css: ['./public/assets/css/admin/app.css'],
        output: './public/assets/css/admin/app' + (debug ? '.purge' : '') + '.css',
        safelist: [
            'svg-inline--fa', // fontawesome
        ],
    };
}