<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Logout as Base;

class Logout extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'sign-out';
    }
}
