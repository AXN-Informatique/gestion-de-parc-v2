<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Website as Base;

class Website extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'external-link';
    }
}
