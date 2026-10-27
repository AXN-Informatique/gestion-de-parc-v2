<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Disable as Base;

class Disable extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'times';
    }
}
