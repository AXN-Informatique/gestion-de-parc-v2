<?php

declare(strict_types=1);

namespace App\View\Components\Admin\Buttons\Actions;

use BladeUIKitBootstrap\Components\Buttons\Actions\Disabled as Base;

class Disabled extends Base
{
    protected function onAttributesSet(): void
    {
        $this->icon ??= 'times';
    }
}
