let mix = require('laravel-mix')

// Sources path configuration
const vendor = 'node_modules/'
const phpVendor = 'vendor/';
const resourcesAssets = 'resources/'
const srcCss = resourcesAssets + 'css/'
const srcImg = resourcesAssets + 'img/'
const srcJs = resourcesAssets + 'js/'
const srcSass = resourcesAssets + 'sass/'
const srcVendor = resourcesAssets + 'vendor/'

// Destinations path configuration
const dest = 'public/assets/'
const destFonts = dest + 'fonts/'
const destCss = dest + 'css/'
const destJs = dest + 'js/'
const destImg = dest + 'img/'
const destVendor = dest + 'vendor/'


/* Configuration
 -----------------------------------------------------------------------------*/

mix
    .webpackConfig({
        devServer: {
            server: 'https',
        },
    })
    .override((webpackConfig) => {
        webpackConfig.module.rules.forEach((rule) => {
            if (rule.test && rule.test.toString().includes('jsx')) {
                if (!rule.exclude) {
                    rule.exclude = [];
                }
                if (!Array.isArray(rule.exclude)) {
                    rule.exclude = [rule.exclude];
                }
                rule.exclude.push(/ckeditor\/build/);
            }
        });
    })
    .sourceMaps(false, 'inline-source-map')
    .version()


/* Auto refresh Browser (npm run hot)
 -----------------------------------------------------------------------------*/

if (process.env.AUTO_REFRESH_BROWSER == 'true') {
    require('laravel-mix-blade-reload')
    mix.bladeReload();

    mix.options({
        hmrOptions: {
            host: `wds.${process.env.APP_HOST}`,
            port: 443,
            https: true,
        },
    });
}


/* Admin
 -----------------------------------------------------------------------------*/

mix
    .sass(srcSass + 'admin/app.scss', destCss + 'admin/app.css')
    .js(srcJs + 'admin/app.js', destJs + 'admin/app.js')
    .js(srcJs + 'admin/exports.js', destJs + 'admin/exports.js')


/* Espace client
    Feuille dédiée : chaîne d'origine du back-office, sans le thème Horizon
 -----------------------------------------------------------------------------*/

mix.sass(srcSass + 'espace-client/app.scss', destCss + 'espace-client/app.css')


/* FontAwesome admin
    Free + Pro families (Brands, Classic, Duotone, Sharp, and Sharp Duotone)
    in all styles (Solid, Regular, Light, and Thin)
 -----------------------------------------------------------------------------*/

mix
    .scripts([
        /* Core */
        vendor + '@fortawesome/fontawesome-pro/js/fontawesome.js',

        /* Brands */
        vendor + '@fortawesome/fontawesome-pro/js/brands.js',

        /* Classic */
        //vendor + '@fortawesome/fontawesome-pro/js/solid.js',
        //vendor + '@fortawesome/fontawesome-pro/js/regular.js',
        vendor + '@fortawesome/fontawesome-pro/js/light.js',
        //vendor + '@fortawesome/fontawesome-pro/js/thin.js',

        /* Duotone */
        //vendor + '@fortawesome/fontawesome-pro/js/duotone.js',
        //vendor + '@fortawesome/fontawesome-pro/js/duotone-regular.js',
        //vendor + '@fortawesome/fontawesome-pro/js/duotone-light.js',
        //vendor + '@fortawesome/fontawesome-pro/js/duotone-thin.js',

        /* Sharp */
        //vendor + '@fortawesome/fontawesome-pro/js/sharp-solid.js',
        //vendor + '@fortawesome/fontawesome-pro/js/sharp-regular.js',
        //vendor + '@fortawesome/fontawesome-pro/js/sharp-light.js',
        //vendor + '@fortawesome/fontawesome-pro/js/sharp-thin.js',

        /* Sharp Duotone */
        //vendor + '@fortawesome/fontawesome-pro/js/sharp-duotone-solid.js',
        //vendor + '@fortawesome/fontawesome-pro/js/sharp-duotone-regular.js',
        //vendor + '@fortawesome/fontawesome-pro/js/sharp-duotone-light.js',
        //vendor + '@fortawesome/fontawesome-pro/js/sharp-duotone-thin.js',

    ], destJs + 'admin/fa-admin.js')


/* App informations
 -----------------------------------------------------------------------------*/

mix
    .sass(srcVendor + 'app-informations/scss/app-informations.scss', destCss + 'app-informations.css')
    //.js(srcVendor + 'app-informations/js/app-informations.js', destJs + 'app-informations.js')


/* Leaflet
 -----------------------------------------------------------------------------*/

mix
    .styles([
        vendor + 'leaflet/dist/leaflet.css',
        vendor + 'leaflet.markercluster/dist/MarkerCluster.Default.css',
        vendor + 'leaflet.markercluster/dist/MarkerCluster.css',
    ], destCss + 'leaflet.css')
    .scripts([
        vendor + 'leaflet/dist/leaflet.js',
        vendor + 'leaflet.markercluster/dist/leaflet.markercluster.js',
        srcJs + 'map.js',
    ], destJs + 'leaflet.js')
    .copy(vendor + 'leaflet/dist/images', destCss + 'images')


mix.copy(vendor + 'autosize/dist/autosize.min.js', destJs + 'autosize.min.js')


/* Polices des thèmes du back-office (auto-hébergées, OFL, sous-ensemble latin)
 -----------------------------------------------------------------------------*/

mix.copy(resourcesAssets + 'fonts', destFonts)


/* Users access
 -----------------------------------------------------------------------------*/

// Auth (page login, reset password, etc.)
mix
    .sass(srcVendor + 'users-access/sass/auth.scss', destCss + 'users-access-auth.css')
    .scripts([
        vendor + 'password-generator/lib/password-generator.js',
        srcVendor + 'users-access/js/auth.js',
    ], destJs + 'users-access-auth.js')

// Users (CSS partagé entre users, roles et permissions)
mix.sass(srcVendor + 'users-access/sass/users.scss', destCss + 'users-access-users.css')

// Admin (bundle unifié : users, roles, permissions, profil)
mix.scripts([
    vendor + 'autosize/dist/autosize.js',
    vendor + 'password-generator/lib/password-generator.js',
    vendor + 'speakingurl/speakingurl.min.js',
    srcVendor + 'users-access/js/users-access.js',
], destJs + 'users-access-admin.js')
