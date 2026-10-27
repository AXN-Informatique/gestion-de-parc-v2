<?php

use App\View\Components\Admin\Buttons\Actions;
use App\View\Components\Admin\Buttons\HelpInfo;
use BladeUIKitBootstrap\ServiceProvider;

/*
|--------------------------------------------------------------------------
|   /!\ IMPORTANT
|--------------------------------------------------------------------------
|
| Only modified values should appear in this file.
|
| This will simplify future updates.
|
| To know all the possible configuration values, please refer to the file:
|
| /vendor/forxer/blade-ui-kit-bootstrap/config/blade-ui-kit-bootstrap.php
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Components
    |--------------------------------------------------------------------------
    |
    | Below you reference all components that should be loaded for your app.
    | By default all components from Blade UI Kit Bootstrap are loaded in.
    | You can disable or overwrite any component that you want.
    |
    */

    'components' => ServiceProvider::defaultComponents()
        ->except([
            // Alerts
            'alert',

            // Badges
            'badge',
        ])
        ->replace([
            // Buttons
            'help-info' => HelpInfo::class,

            // Actions buttons
            'btn-back' => Actions\Back\Back::class,
            'btn-back-list' => Actions\Back\BackList::class,
            'btn-back-home' => Actions\Back\BackHome::class,
            'btn-archive' => Actions\Archive::class,
            'btn-archives' => Actions\Archives::class,
            'btn-cancel' => Actions\Cancel::class,
            'btn-copy' => Actions\Copy::class,
            'btn-create' => Actions\Create::class,
            'btn-delete' => Actions\Delete::class,
            'btn-destroy' => Actions\Destroy::class,
            'btn-disable' => Actions\Disable::class,
            'btn-disabled' => Actions\Disabled::class,
            'btn-duplicate' => Actions\Duplicate::class,
            'btn-edit' => Actions\Edit::class,
            'btn-email' => Actions\Email::class,
            'btn-enable' => Actions\Enable::class,
            'btn-enabled' => Actions\Enabled::class,
            'btn-logout' => Actions\Logout::class,
            'btn-confirm-modal-yes' => Actions\Modal\ConfirmYes::class,
            'btn-confirm-modal-no' => Actions\Modal\ConfirmNo::class,
            'btn-move-down' => Actions\MoveDown::class,
            'btn-move-up' => Actions\MoveUp::class,
            'btn-phone' => Actions\Phone::class,
            'btn-preview' => Actions\Preview::class,
            'btn-recycle-bin' => Actions\RecycleBin::class,
            'btn-restore' => Actions\Restore::class,
            'btn-save' => Actions\Save::class,
            'btn-show' => Actions\Show::class,
            'btn-website' => Actions\Website::class,
        ])
        ->components(),

    /*
    |--------------------------------------------------------------------------
    | Button Icon Formats
    |--------------------------------------------------------------------------
    |
    | These two configuration options allow you to define formats
    | for PHP's native sprintf() function.
    |
    | This is to easily and consistently add icons to buttons.
    |
    | For example using Bootstrap Icons (https://icons.getbootstrap.com/).
    |
    | With the icon fonts:
    |
    |   'btn_start_icon_format' => '<i class="bi bi-%s"></i>',
    |
    | Or with the SVG sprite:
    |
    |   'btn_start_icon_format' => '<svg class="bi" fill="currentColor"><use xlink:href="bootstrap-icons.svg#%s"/></svg>',
    |
    | Want to use FontAwesome (https://fontawesome.com/) instead?
    | No problem, for example:
    |
    |   'btn_start_icon_format' => '<i class="fa-solid fa-%s"></i>',
    |
    */

    'btn_start_icon_format' => '<i class="fa-light fa-%s"></i>',

    'btn_end_icon_format' => '<i class="fa-light fa-%s"></i>',
];
